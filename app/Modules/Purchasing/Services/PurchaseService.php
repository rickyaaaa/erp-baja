<?php

namespace App\Modules\Purchasing\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Alur pembelian: pesan → terima (stok, harga rata-rata, riwayat harga, utang) → bayar. */
class PurchaseService
{
    public static function save(array $in, string $status, ?int $draftId = null): int
    {
        return Store::write(function () use ($in, $status, $draftId) {
            $supplier = Store::data()->suppliers[$in['supplier_id']] ?? null;
            if (! $supplier?->is_active) {
                Ledger::fail('Supplier ini sudah nonaktif. Pilih supplier lain.', 'supplier_id');
            }
            $lines = [];
            foreach ($in['items'] as $i) {
                $v = Store::data()->variants[$i['variant_id']] ?? null;
                $subtotal = round($i['qty'] * $i['unit_price']) - $i['discount'];
                if (! $v?->is_active || $subtotal < 0) {
                    Ledger::fail('Periksa baris barang: produk harus aktif dan diskon tidak boleh melebihi nilainya.', 'items');
                }
                $lines[] = ['variant_id' => $v->id, 'qty' => $i['qty'], 'cost_price' => $i['unit_price'], 'discount' => $i['discount'], 'subtotal' => $subtotal];
            }
            $subtotal = array_sum(array_column($lines, 'subtotal'));
            if ($in['discount'] > $subtotal) {
                Ledger::fail('Diskon pembelian melebihi subtotal.', 'discount');
            }
            $date = Carbon::parse($in['order_date']);
            $row = ['supplier_id' => $supplier->id, 'order_date' => $date, 'payment_term_days' => $in['term'], 'subtotal' => $subtotal, 'discount' => $in['discount'], 'total' => $subtotal - $in['discount'], 'note' => $in['note'] ?? null, 'status' => $status];
            if ($draftId) {
                self::expect($draftId, ['draft']);
                Ledger::update('purchase_orders', $draftId, $row);
                DB::table('purchase_order_items')->where('purchase_order_id', $draftId)->delete();
            } else {
                $draftId = Ledger::insert('purchase_orders', $row + ['branch_id' => $in['branch_id'], 'po_number' => Ledger::number('PO', $in['branch_id'], $date), 'created_by' => auth()->id()]);
            }
            foreach ($lines as $line) {
                Ledger::insert('purchase_order_items', ['purchase_order_id' => $draftId] + $line);
            }

            return $draftId;
        });
    }

    private static function expect(int $id, array $statuses): object
    {
        $po = Ledger::lock('purchase_orders', $id);
        if (! in_array($po->status, $statuses, true)) {
            Ledger::fail('Status pembelian sudah berubah. Muat ulang halaman lalu coba lagi.');
        }

        return $po;
    }

    public static function setStatus(int $id, array $from, string $to): void
    {
        Store::write(function () use ($id, $from, $to) {
            self::expect($id, $from);
            Ledger::update('purchase_orders', $id, ['status' => $to]);
        });
    }

    /** @param array<int, float|null> $quantities id baris => jumlah yang datang kali ini */
    public static function receive(int $id, array $quantities, string $date, ?string $note): string
    {
        return Store::write(function () use ($id, $quantities, $date, $note) {
            $po = self::expect($id, ['dikirim', 'diterima_sebagian']);
            $supplier = Store::data()->suppliers[$po->supplier_id];
            // Diskon tingkat dokumen ikut menurunkan harga modal tiap barang
            $ratio = $po->subtotal > 0 ? $po->total / $po->subtotal : 1;
            $value = 0;
            $complete = true;
            foreach (DB::table('purchase_order_items')->where('purchase_order_id', $id)->get() as $i) {
                $left = $i->qty - $i->received_qty;
                $qty = (float) ($quantities[$i->id] ?? 0);
                if ($qty < 0 || $qty > $left) {
                    Ledger::fail('Jumlah diterima melebihi sisa pesanan.', "qty[$i->id]");
                }
                $complete = $complete && $qty == $left;
                if ($qty > 0) {
                    $cost = round($i->subtotal / $i->qty * $ratio, 2);
                    $value += $qty * $i->subtotal / $i->qty * $ratio;
                    self::updateCost($i->variant_id, $po->supplier_id, $qty, $cost, $date, $id);
                    Ledger::move($po->branch_id, $i->variant_id, 'in', $qty, 'purchase_order', $id, implode(', ', array_filter([$supplier->name, $note])));
                    Ledger::update('purchase_order_items', $i->id, ['received_qty' => $i->received_qty + $qty]);
                }
            }
            if ($value <= 0) {
                Ledger::fail('Isi jumlah diterima minimal untuk satu barang.', 'form');
            }
            Ledger::update('purchase_orders', $id, ['status' => $complete ? 'diterima' : 'diterima_sebagian', 'received_date' => $date]);
            self::owe($po, round($value), Carbon::parse($date));

            return $complete ? 'diterima' : 'diterima_sebagian';
        });
    }

    private static function updateCost(int $variantId, int $supplierId, float $qty, float $cost, string $date, int $poId): void
    {
        $v = Ledger::lock('product_variants', $variantId);
        $onHand = max(0, (float) DB::table('stocks')->where('variant_id', $variantId)->sum('qty_on_hand'));
        Ledger::update('product_variants', $variantId, ['last_cost_price' => $cost, 'average_cost_price' => round(($onHand * $v->average_cost_price + $qty * $cost) / ($onHand + $qty), 2)]);

        $last = DB::table('supplier_prices')->where(['supplier_id' => $supplierId, 'variant_id' => $variantId])->orderByDesc('effective_date')->orderByDesc('id')->value('cost_price');
        if ($last === null || (float) $last !== $cost) {
            Ledger::insert('supplier_prices', ['supplier_id' => $supplierId, 'variant_id' => $variantId, 'cost_price' => $cost, 'effective_date' => $date, 'source_purchase_id' => $poId]);
            Ledger::audit('ubah_harga_beli', 'product_variant', $variantId, $v->sku, $last === null ? null : (float) $last, $cost);
        }
    }

    /** Utang dibuat pada penerimaan pertama lalu bertambah di penerimaan berikutnya. */
    private static function owe(object $po, float $value, Carbon $date): void
    {
        $due = $date->copy()->addDays($po->payment_term_days);
        $payable = DB::table('supplier_payables')->where('purchase_order_id', $po->id)->lockForUpdate()->first();
        if (! $payable) {
            Ledger::insert('supplier_payables', ['branch_id' => $po->branch_id, 'supplier_id' => $po->supplier_id, 'purchase_order_id' => $po->id, 'payable_number' => Ledger::number('UTG', $po->branch_id, $date), 'total_amount' => $value, 'due_date' => $due, 'status' => 'unpaid']);

            return;
        }
        Ledger::update('supplier_payables', $payable->id, ['total_amount' => $payable->total_amount + $value, 'status' => $payable->paid_amount > 0 ? 'partial' : 'unpaid'] + ($payable->status === 'paid' ? ['due_date' => $due] : []));
    }

    public static function pay(int $payableId, array $in): float
    {
        return Store::write(function () use ($payableId, $in) {
            $p = Ledger::lock('supplier_payables', $payableId);
            $left = $p->total_amount - $p->paid_amount;
            if ($in['amount'] > $left) {
                Ledger::fail('Jumlah melebihi sisa utang '.rupiah($left).'.', 'amount');
            }
            Ledger::insert('payable_payments', [
                'supplier_payable_id' => $payableId, 'payment_date' => Ledger::at($in['payment_date']), 'amount' => $in['amount'], 'method' => $in['method'],
                'reference_number' => $in['reference_number'] ?? null, 'note' => $in['note'] ?? null, 'created_by' => auth()->id(),
            ]);
            Ledger::update('supplier_payables', $payableId, ['paid_amount' => $p->paid_amount + $in['amount'], 'status' => $in['amount'] >= $left ? 'paid' : 'partial']);
            Ledger::audit('pembayaran', 'supplier_payable', $payableId, $p->payable_number, null, $in['amount']);

            return $left - $in['amount'];
        });
    }
}
