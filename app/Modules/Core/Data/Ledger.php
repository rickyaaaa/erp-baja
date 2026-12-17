<?php

namespace App\Modules\Core\Data;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Langkah tulis yang dipakai bersama oleh service semua modul. */
class Ledger
{
    public static function insert(string $table, array $row): int
    {
        return DB::table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
    }

    public static function update(string $table, int $id, array $row): void
    {
        DB::table($table)->where('id', $id)->update($row + ['updated_at' => now()]);
    }

    /** Ambil satu baris dan kunci sampai transaksi selesai. */
    public static function lock(string $table, int $id): object
    {
        return DB::table($table)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }

    public static function fail(string $message, string $field = 'form'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /** Nomor dokumen berikutnya, berurutan per jenis, cabang, dan tahun. */
    public static function number(string $type, int $branchId, Carbon $date): string
    {
        $key = ['type' => $type, 'branch_id' => $branchId, 'year' => $date->year];
        DB::table('document_sequences')->insertOrIgnore($key + ['last' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('document_sequences')->where($key)->lockForUpdate()->first();
        self::update('document_sequences', $row->id, ['last' => $row->last + 1]);

        // Cabang pertama (pusat) tanpa kode supaya nomornya pendek
        $code = $branchId === (int) DB::table('branches')->min('id') ? '' : DB::table('branches')->where('id', $branchId)->value('code').'-';
        $format = ['INV' => config('retailops.documents.invoice'), 'PO' => config('retailops.documents.purchase'), 'SJ' => config('retailops.documents.delivery')][$type] ?? "$type-{nomor}/{tahun}";

        return strtr($format, ['{nomor}' => $code.str_pad((string) ($row->last + 1), config('retailops.documents.digits'), '0', STR_PAD_LEFT), '{tahun}' => $date->year]);
    }

    public static function stock(int $branchId, int $variantId): float
    {
        return (float) DB::table('stocks')->where(['branch_id' => $branchId, 'variant_id' => $variantId])->lockForUpdate()->value('qty_on_hand');
    }

    /** Catat di kartu stok sekaligus perbarui jumlah tersedia. Qty negatif berarti keluar. */
    public static function move(int $branchId, int $variantId, string $type, float $qty, string $reference, ?int $referenceId, ?string $note, ?Carbon $at = null): void
    {
        $at ??= now();
        $left = self::stock($branchId, $variantId) + $qty;
        if ($left < 0) {
            $v = Store::data()->variants[$variantId];
            self::fail("Stok {$v->product->name} ".Store::spec($v).' tidak cukup. Tersedia '.angka($left - $qty)." $v->unit.", 'items');
        }
        DB::table('stocks')->updateOrInsert(
            ['branch_id' => $branchId, 'variant_id' => $variantId],
            fn ($exists) => ['qty_on_hand' => $left, 'last_movement_at' => $at, 'updated_at' => now()] + ($exists ? [] : ['created_at' => now()]),
        );
        self::insert('stock_movements', [
            'branch_id' => $branchId, 'variant_id' => $variantId, 'type' => $type, 'qty' => $qty, 'unit_cost' => DB::table('product_variants')->where('id', $variantId)->value('average_cost_price'),
            'reference_type' => $reference, 'reference_id' => $referenceId, 'note' => $note, 'created_by' => auth()->id(), 'occurred_at' => $at,
        ]);
    }

    public static function audit(string $action, ?string $type, ?int $id, ?string $label, int|float|string|null $old = null, int|float|string|null $new = null, ?int $userId = null): void
    {
        $json = fn ($v) => $v === null ? null : json_encode(['nilai' => $v]);
        DB::table('audit_logs')->insert([
            'user_id' => $userId ?? auth()->id(), 'action' => $action, 'subject_type' => $type, 'subject_id' => $id, 'subject_label' => $label,
            'old_values' => $json($old), 'new_values' => $json($new), 'ip_address' => request()->ip(), 'created_at' => now(),
        ]);
    }

    /** Tanggal dari form disimpan bersama jam saat ini supaya urutan hari yang sama tetap benar. */
    public static function at(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date)->setTimeFrom(now());
    }
}
