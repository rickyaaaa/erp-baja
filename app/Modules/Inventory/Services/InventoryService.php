<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /** Samakan stok dengan hasil hitung fisik. Mengembalikan jumlah varian yang berubah. */
    public static function opname(int $branchId, array $rows): int
    {
        return Store::write(function () use ($branchId, $rows) {
            $changed = 0;
            foreach ($rows as $r) {
                $diff = $r['count'] - Ledger::stock($branchId, $r['variant_id']);
                if ($diff == 0) {
                    continue;
                }
                if (empty($r['reason'])) {
                    Ledger::fail('Pilih alasan untuk setiap varian yang selisih.');
                }
                Ledger::move($branchId, $r['variant_id'], 'adjustment', $diff, 'stock_opname', null, $r['reason']);
                $changed++;
            }

            return $changed;
        });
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
