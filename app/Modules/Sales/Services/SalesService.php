<?php

namespace App\Modules\Sales\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Facades\DB;

/**
 * Alur penjualan: draft → terbit (stok keluar, HPP dikunci, komisi tercatat) →
 * dibayar. Semua total dihitung di sini; angka dari browser hanya pratinjau.
 */
class SalesService
{
    /**
     * @param  array{branch_id: int, customer_id: int, invoice_date: string, term: int, salesperson_employee_id: int, items: array, discount: int, note: ?string}  $in
     */
    public static function save(array $in, ?int $draftId = null): int
    {
        return Store::write(function () use ($in, $draftId) {
            $user = auth()->user();
            $customer = Store::data()->customers[$in['customer_id']] ?? null;
            if (! $customer?->is_active) {
                Ledger::fail('Pelanggan ini sudah nonaktif. Pilih pelanggan lain.', 'customer_id');
            }
            $staff = Store::data()->employees[$in['salesperson_employee_id']] ?? null;
            if (! $staff?->is_active) {
                Ledger::fail('Pilih salesperson yang masih aktif.', 'salesperson_employee_id');
            }

            $lines = self::lines($in['items'], $user->role === 'sales');
            $subtotal = array_sum(array_column($lines, 'subtotal'));
            $cost = array_sum(array_map(fn ($l) => $l['qty'] * $l['cost_price_snapshot'], $lines));
            if ($in['discount'] > $subtotal) {
                Ledger::fail('Diskon invoice melebihi subtotal.', 'discount');
            }
            $total = $subtotal - $in['discount'];
            if ($total < $cost && ! $user->can('view-margin')) {
                Ledger::fail('Total setelah diskon di bawah harga minimum. Kurangi diskon atau minta owner yang menyimpan.', 'discount');
            }

            $date = Ledger::at($in['invoice_date']);
            $row = [
                'branch_id' => $in['branch_id'], 'customer_id' => $customer->id, 'invoice_date' => $date, 'due_date' => $date->copy()->startOfDay()->addDays($in['term']),
                'salesperson_employee_id' => $staff->id, 'subtotal' => $subtotal, 'discount' => $in['discount'], 'total' => $total, 'total_cost' => $cost, 'note' => $in['note'] ?? null,
            ];
            if ($draftId) {
                $draft = Ledger::lock('sales_invoices', $draftId);
                self::expect($draft->status === 'draft');
                Ledger::update('sales_invoices', $draftId, ['branch_id' => $draft->branch_id] + $row);
                DB::table('sales_invoice_items')->where('sales_invoice_id', $draftId)->delete();
            } else {
                $draftId = Ledger::insert('sales_invoices', $row + ['invoice_number' => Ledger::number('INV', $in['branch_id'], $date), 'status' => 'draft', 'created_by' => $user->id]);
            }
            foreach ($lines as $line) {
                Ledger::insert('sales_invoice_items', ['sales_invoice_id' => $draftId] + $line);
            }

            return $draftId;
        });
    }

    private static function lines(array $items, bool $lockPrice): array
    {
        $lines = [];
        foreach ($items as $i) {
            $v = Store::data()->variants[$i['variant_id']] ?? null;
            if (! $v || ! $v->is_active || ! $v->product->is_active) {
                Ledger::fail('Ada produk yang sudah tidak aktif. Hapus barisnya lalu simpan lagi.', 'items');
            }
            $name = $v->product->name.' '.Store::spec($v);
            $price = $lockPrice ? $v->selling_price : (float) $i['unit_price'];
            $subtotal = round($i['qty'] * $price) - $i['discount'];
            if ($subtotal < 0) {
                Ledger::fail("Diskon $name melebihi nilai barisnya.", 'items');
            }
            if ($subtotal < $i['qty'] * $v->average_cost_price && ! auth()->user()->can('view-margin')) {
                Ledger::fail("Harga $name di bawah harga minimum. Kurangi diskon atau minta owner yang menyimpan.", 'items');
            }
            $lines[] = ['variant_id' => $v->id, 'qty' => $i['qty'], 'unit_price' => $price, 'cost_price_snapshot' => $v->average_cost_price, 'discount' => $i['discount'], 'subtotal' => $subtotal];
        }

        return $lines;
    }

    private static function expect(bool $ok): void
    {
        if (! $ok) {
            Ledger::fail('Status invoice sudah berubah. Muat ulang halaman lalu coba lagi.');
        }
    }

    /** Margin baris di bawah target varian. Toleransi 0,05 poin sama dengan pratinjau di browser. */
    public static function belowTarget(float $subtotal, float $cost, ?float $target): bool
    {
        return $subtotal > 0 && $target !== null && ($subtotal - $cost) / $subtotal * 100 < $target - 0.05;
    }

    /** Nama barang di invoice yang marginnya di bawah target, dihitung dengan harga modal rata-rata terkini. */
    public static function lowMargin(object $inv): array
    {
        return collect($inv->items)->filter(fn ($i) => self::belowTarget($i->subtotal, $i->qty * $i->variant->average_cost_price, $i->variant->target_margin_percent))
            ->map(fn ($i) => $i->variant->product->name.' '.Store::spec($i->variant))->values()->all();
    }

    /**
     * Draft menjadi invoice: stok keluar, HPP dikunci, komisi tercatat.
     * Peran yang melihat margin harus mengonfirmasi bila ada baris di bawah target.
     */
    public static function issue(int $id, bool $marginConfirmed = false): void
    {
        Store::write(function () use ($id, $marginConfirmed) {
            $inv = Ledger::lock('sales_invoices', $id);
            self::expect($inv->status === 'draft');
            $customer = Store::data()->customers[$inv->customer_id];
            $cost = 0;
            $low = [];
            foreach (DB::table('sales_invoice_items')->where('sales_invoice_id', $id)->orderBy('id')->get() as $i) {
                $variant = DB::table('product_variants')->where('id', $i->variant_id)->first(['average_cost_price', 'target_margin_percent']);
                $unit = (float) $variant->average_cost_price;
                if (self::belowTarget((float) $i->subtotal, $unit * $i->qty, $variant->target_margin_percent === null ? null : (float) $variant->target_margin_percent)) {
                    $v = Store::data()->variants[$i->variant_id];
                    $low[] = $v->product->name.' '.Store::spec($v);
                }
                Ledger::update('sales_invoice_items', $i->id, ['cost_price_snapshot' => $unit]);
                Ledger::move($inv->branch_id, $i->variant_id, 'out', -$i->qty, 'sales_invoice', $id, $customer->name);
                $cost += $unit * $i->qty;
            }
            if ($low && auth()->user()?->can('view-margin')) {
                if (! $marginConfirmed) {
                    Ledger::fail('Margin '.implode(', ', $low).' di bawah target. Centang konfirmasi kalau tetap ingin menerbitkan.', 'margin_confirmed');
                }
                Ledger::audit('margin_rendah', 'sales_invoice', $id, $inv->invoice_number, null, count($low).' baris di bawah target');
            }
            Ledger::update('sales_invoices', $id, ['status' => 'terkirim', 'total_cost' => $cost]);

            $rate = (float) (Store::data()->employees[$inv->salesperson_employee_id]->commission_rate ?? 0);
            if ($rate > 0) {
                Ledger::insert('commission_records', [
                    'employee_id' => $inv->salesperson_employee_id, 'branch_id' => $inv->branch_id, 'sales_invoice_id' => $id, 'sale_amount' => $inv->total, 'commission_rate' => $rate,
                    'commission_amount' => round($inv->total * $rate / 100), 'period' => substr($inv->invoice_date, 0, 7), 'status' => 'pending',
                ]);
            }
        });
    }

    /** @param array{amount: int, payment_date: string, method: string, reference_number: ?string, note: ?string} $in */
    public static function pay(int $id, array $in): float
    {
        return Store::write(function () use ($id, $in) {
            $inv = Ledger::lock('sales_invoices', $id);
            self::expect(in_array($inv->status, ['terkirim', 'sebagian_dibayar'], true));
            $left = $inv->total - $inv->paid_amount;
            if ($in['amount'] > $left) {
                Ledger::fail('Jumlah melebihi sisa tagihan '.rupiah($left).'.', 'amount');
            }
            Ledger::insert('receivable_payments', [
                'sales_invoice_id' => $id, 'payment_date' => Ledger::at($in['payment_date']), 'amount' => $in['amount'], 'method' => $in['method'],
                'reference_number' => $in['reference_number'] ?? null, 'note' => $in['note'] ?? null, 'created_by' => auth()->id(),
            ]);
            Ledger::update('sales_invoices', $id, ['paid_amount' => $inv->paid_amount + $in['amount'], 'status' => $in['amount'] >= $left ? 'lunas' : 'sebagian_dibayar']);
            Ledger::audit('pembayaran', 'sales_invoice', $id, $inv->invoice_number, null, $in['amount']);

            return $left - $in['amount'];
        });
    }

    /** Draft cukup ditandai batal. Invoice terbit dibatalkan dengan mengembalikan stok dan menghapus komisinya. */
    public static function cancel(int $id): void
    {
        Store::write(function () use ($id) {
            $inv = Ledger::lock('sales_invoices', $id);
            self::expect(in_array($inv->status, ['draft', 'terkirim'], true));
            if ($inv->status === 'terkirim') {
                if (DB::table('delivery_notes')->where('sales_invoice_id', $id)->where('status', '!=', 'draft')->exists()) {
                    Ledger::fail('Barangnya sudah dikirim, jadi invoice ini tidak bisa dibatalkan.');
                }
                if (DB::table('commission_records')->where('sales_invoice_id', $id)->where('status', 'paid')->exists()) {
                    Ledger::fail('Komisi invoice ini sudah dibayar, jadi invoice tidak bisa dibatalkan.');
                }
                foreach (DB::table('sales_invoice_items')->where('sales_invoice_id', $id)->get() as $i) {
                    Ledger::move($inv->branch_id, $i->variant_id, 'return', $i->qty, 'sales_invoice', $id, 'Invoice dibatalkan');
                }
                DB::table('delivery_notes')->where('sales_invoice_id', $id)->delete();
                DB::table('commission_records')->where('sales_invoice_id', $id)->delete();
            }
            Ledger::update('sales_invoices', $id, ['status' => 'batal']);
        });
    }
}
