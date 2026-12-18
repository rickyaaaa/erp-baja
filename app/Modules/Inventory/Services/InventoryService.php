<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Ajukan hasil hitung fisik. Stok baru berubah setelah owner menyetujui;
     * opname yang diajukan owner sendiri langsung disetujui. Null bila semua cocok.
     */
    public static function submitOpname(int $branchId, array $rows): ?int
    {
        return Store::write(function () use ($branchId, $rows) {
            $items = [];
            foreach ($rows as $r) {
                $system = Ledger::stock($branchId, $r['variant_id']);
                $diff = round($r['count'] - $system, 2);
                if ($diff == 0) {
                    continue;
                }
                if (empty($r['reason'])) {
                    Ledger::fail('Pilih alasan untuk setiap varian yang selisih.');
                }
                $items[$r['variant_id']] = ['variant_id' => $r['variant_id'], 'system_qty' => $system, 'counted_qty' => $r['count'], 'diff' => $diff, 'reason' => $r['reason']];
            }
            if (! $items) {
                return null;
            }
            $waiting = DB::table('stock_opname_items')->join('stock_opnames', 'stock_opnames.id', '=', 'stock_opname_items.stock_opname_id')
                ->where(['stock_opnames.status' => 'pending', 'stock_opnames.branch_id' => $branchId])->whereIn('variant_id', array_keys($items))
                ->first(['opname_number', 'variant_id']);
            if ($waiting) {
                $v = Store::data()->variants[$waiting->variant_id];
                Ledger::fail("{$v->product->name} ".Store::spec($v)." masih menunggu persetujuan di $waiting->opname_number. Tunggu owner memutuskannya dulu.");
            }

            $number = Ledger::number('OPN', $branchId, now());
            $id = Ledger::insert('stock_opnames', ['branch_id' => $branchId, 'opname_number' => $number, 'status' => 'pending', 'created_by' => auth()->id()]);
            foreach ($items as $item) {
                Ledger::insert('stock_opname_items', ['stock_opname_id' => $id] + $item);
            }
            Ledger::audit('opname_diajukan', 'stock_opname', $id, $number, null, count($items).' varian selisih');
            if (auth()->user()->can('stock.approve')) {
                self::approveOpname($id);
            }

            return $id;
        });
    }

    /** Selisih yang dicatat saat hitung diterapkan ke stok, jadi transaksi sesudahnya tetap terhitung. */
    public static function approveOpname(int $id): void
    {
        Store::write(function () use ($id) {
            $o = self::pending($id);
            foreach (DB::table('stock_opname_items')->where('stock_opname_id', $id)->orderBy('id')->get() as $i) {
                Ledger::move($o->branch_id, $i->variant_id, 'adjustment', (float) $i->diff, 'stock_opname', $id, $i->reason);
            }
            Ledger::update('stock_opnames', $id, ['status' => 'approved', 'decided_by' => auth()->id(), 'decided_at' => now()]);
            Ledger::audit('opname_disetujui', 'stock_opname', $id, $o->opname_number);
        });
    }

    public static function rejectOpname(int $id, string $reason): void
    {
        Store::write(function () use ($id, $reason) {
            $o = self::pending($id);
            Ledger::update('stock_opnames', $id, ['status' => 'rejected', 'rejection_reason' => $reason, 'decided_by' => auth()->id(), 'decided_at' => now()]);
            Ledger::audit('opname_ditolak', 'stock_opname', $id, $o->opname_number, null, $reason);
        });
    }

    private static function pending(int $id): object
    {
        $o = Ledger::lock('stock_opnames', $id);
        if ($o->status !== 'pending') {
            Ledger::fail('Opname ini sudah diputuskan. Muat ulang halaman untuk melihat statusnya.');
        }

        return $o;
    }

    public static function createTransfer(array $in): int
    {
        return Store::write(function () use ($in) {
            $items = collect($in['items'])->groupBy('variant_id')->map(fn ($g) => $g->sum('qty'));
            foreach ($items as $variantId => $qty) {
                if (Ledger::stock($in['from_branch_id'], $variantId) < $qty) {
                    Ledger::fail('Stok di cabang asal tidak cukup untuk salah satu barang.', 'items');
                }
            }
            $id = Ledger::insert('stock_transfers', [
                'from_branch_id' => $in['from_branch_id'], 'to_branch_id' => $in['to_branch_id'], 'transfer_number' => Ledger::number('TRF', $in['from_branch_id'], Carbon::parse($in['transfer_date'])),
                'transfer_date' => $in['transfer_date'], 'status' => 'draft', 'note' => $in['note'] ?? null, 'created_by' => auth()->id(),
            ]);
            foreach ($items as $variantId => $qty) {
                Ledger::insert('stock_transfer_items', ['stock_transfer_id' => $id, 'variant_id' => $variantId, 'qty' => $qty]);
            }

            return $id;
        });
    }

    /** Kirim: stok cabang asal berkurang. Terima: stok cabang tujuan bertambah. */
    public static function advance(object $transfer, string $to): void
    {
        Store::write(function () use ($transfer, $to) {
            $t = Ledger::lock('stock_transfers', $transfer->id);
            if ($t->status !== ['dikirim' => 'draft', 'diterima' => 'dikirim'][$to]) {
                Ledger::fail('Status transfer sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            foreach ($transfer->items as $i) {
                $to === 'dikirim'
                    ? Ledger::move($t->from_branch_id, $i->variant_id, 'transfer_out', -$i->qty, 'stock_transfer', $t->id, 'Ke '.$transfer->to->name)
                    : Ledger::move($t->to_branch_id, $i->variant_id, 'transfer_in', $i->qty, 'stock_transfer', $t->id, 'Dari '.$transfer->from->name);
            }
            Ledger::update('stock_transfers', $t->id, ['status' => $to]);
        });
    }

    public static function deleteTransfer(int $id): void
    {
        Store::write(function () use ($id) {
            if (Ledger::lock('stock_transfers', $id)->status !== 'draft') {
                Ledger::fail('Transfer yang sudah dikirim tidak bisa dihapus.');
            }
            DB::table('stock_transfers')->where('id', $id)->delete();
        });
    }
}
