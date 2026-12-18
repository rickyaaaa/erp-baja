<?php

namespace App\Modules\Core\Data;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Isi database sebagai objek yang sudah saling terhubung, dimuat per kelompok saat
 * pertama dipakai. Nama properti mengikuti kolom di PRD bagian 6.
 *
 * @property-read array $branches
 * @property-read array $users
 * @property-read array $employees
 * @property-read array $categories
 * @property-read array $units
 * @property-read array $products
 * @property-read array $variants
 * @property-read array $suppliers
 * @property-read array $customers
 * @property-read array<int, array<int, float>> $stock stok[cabang][varian]
 * @property-read array $invoices
 * @property-read array $deliveries
 * @property-read array $commissions
 * @property-read array $purchases
 * @property-read array $payables
 * @property-read array $expenses
 * @property-read array $transfers
 * @property-read array $opnames
 * @property-read array $movements
 * @property-read array $supplierPrices
 * @property-read array $sellingPriceLogs
 * @property-read array $audits
 */
class Snapshot
{
    private array $loaded = [];

    /** Hasil hitungan yang dipakai berulang selama datanya belum berubah. */
    public array $memo = [];

    public function __get(string $name): array
    {
        if (! array_key_exists($name, $this->loaded)) {
            $result = $this->$name();
            $this->loaded[$name] ??= $result;
        }

        return $this->loaded[$name];
    }

    /** @return array<int, object> baris tabel berkunci id, dengan tipe kolom yang dirapikan */
    private function rows(string $table, array $numbers = [], array $dates = [], array $flags = [], ?callable $query = null): array
    {
        $out = [];
        $cache = [];
        $builder = DB::table($table);
        foreach (($query ? $query($builder) : $builder->orderBy('id'))->get() as $row) {
            foreach ($numbers as $k) {
                $row->$k = (float) $row->$k;
            }
            foreach ($dates as $k) {
                // Tanggal yang sama dipakai ulang; membuat objek Carbon relatif mahal
                $row->$k = $row->$k === null ? null : ($cache[$row->$k] ??= Carbon::parse($row->$k));
            }
            foreach ($flags as $k) {
                $row->$k = (bool) $row->$k;
            }
            $out[$row->id] = $row;
        }

        return $out;
    }

    /** @param array<int, object> $parents */
    private function children(array $parents, string $table, string $key, string $property, array $numbers, array $dates = []): void
    {
        foreach ($parents as $p) {
            $p->$property = [];
        }
        $variants = $this->variants;
        $users = $this->users;
        foreach ($this->rows($table, $numbers, $dates) as $row) {
            if (isset($row->variant_id)) {
                $row->variant = $variants[$row->variant_id];
            }
            if (isset($row->created_by)) {
                $row->user = $users[$row->created_by];
            }
            $parents[$row->$key]->$property[] = $row;
        }
    }

    private function branches(): array
    {
        return $this->rows('branches', flags: ['is_active']);
    }

    private function employees(): array
    {
        $rows = $this->rows('employees', ['commission_rate'], ['joined_at'], ['is_active']);
        foreach ($rows as $e) {
            $e->branch = $this->branches[$e->branch_id];
        }

        return $rows;
    }

    private function users(): array
    {
        $employees = array_column(array_filter($this->employees, fn ($e) => $e->user_id), null, 'user_id');
        $rows = $this->rows('users', dates: ['last_login_at'], flags: ['is_active', 'must_change_password']);
        foreach ($rows as $u) {
            unset($u->password, $u->remember_token);
            $u->branch = $u->branch_id ? $this->branches[$u->branch_id] : null;
            $u->employee = $employees[$u->id] ?? null;
            $u->employee_id = $u->employee?->id;
        }

        return $rows;
    }

    private function categories(): array
    {
        return $this->rows('categories', flags: ['is_active']);
    }

    private function units(): array
    {
        return $this->rows('units');
    }

    private function products(): array
    {
        $rows = $this->rows('products', ['min_stock'], flags: ['is_active']);
        foreach ($rows as $p) {
            $p->category = $this->categories[$p->category_id];
            $p->variants = [];
        }
        $variants = $this->rows('product_variants', ['thickness', 'last_cost_price', 'average_cost_price', 'selling_price', 'target_margin_percent'], flags: ['is_active'], query: fn ($q) => $q->orderBy('product_id')->orderBy('thickness')->orderBy('id'));
        foreach ($variants as $v) {
            $v->product = $rows[$v->product_id];
            $v->min_stock = $v->product->min_stock;
            $v->product->variants[] = $v;
        }
        $this->loaded['variants'] = $variants;

        return $rows;
    }

    private function variants(): array
    {
        $this->products;

        return $this->loaded['variants'];
    }

    private function suppliers(): array
    {
        return $this->rows('suppliers', flags: ['is_active']);
    }

    private function customers(): array
    {
        return $this->rows('customers', ['credit_limit'], flags: ['is_active']);
    }

    private function stock(): array
    {
        $out = [];
        foreach (DB::table('stocks')->orderBy('branch_id')->orderBy('variant_id')->get(['branch_id', 'variant_id', 'qty_on_hand']) as $s) {
            $out[$s->branch_id][$s->variant_id] = (float) $s->qty_on_hand;
        }

        return $out;
    }

    private function invoices(): array
    {
        $rows = $this->rows('sales_invoices', ['subtotal', 'discount', 'tax', 'total', 'total_cost', 'paid_amount'], ['invoice_date', 'due_date'], query: fn ($q) => $q->orderByDesc('invoice_date')->orderByDesc('id'));
        foreach ($rows as $i) {
            $i->branch = $this->branches[$i->branch_id];
            $i->customer = $this->customers[$i->customer_id];
            $i->salesperson = $this->employees[$i->salesperson_employee_id] ?? null;
            $i->creator = $this->users[$i->created_by];
            $i->delivery = null;
        }
        $this->children($rows, 'sales_invoice_items', 'sales_invoice_id', 'items', ['qty', 'unit_price', 'cost_price_snapshot', 'discount', 'subtotal']);
        $this->children($rows, 'receivable_payments', 'sales_invoice_id', 'payments', ['amount'], ['payment_date']);

        $notes = $this->rows('delivery_notes', dates: ['delivery_date'], query: fn ($q) => $q->orderByDesc('delivery_date')->orderByDesc('id'));
        foreach ($notes as $n) {
            $n->branch = $this->branches[$n->branch_id];
            $n->invoice = $rows[$n->sales_invoice_id];
            $n->invoice->delivery = $n;
        }
        $this->children($notes, 'delivery_note_items', 'delivery_note_id', 'items', ['qty']);
        $this->loaded['deliveries'] = $notes;

        return $rows;
    }

    private function deliveries(): array
    {
        $this->invoices;

        return $this->loaded['deliveries'];
    }

    private function commissions(): array
    {
        $rows = $this->rows('commission_records', ['sale_amount', 'commission_rate', 'commission_amount'], query: fn ($q) => $q->orderByDesc('id'));
        foreach ($rows as $c) {
            $c->employee = $this->employees[$c->employee_id];
            $c->branch = $this->branches[$c->branch_id];
            $c->invoice = $this->invoices[$c->sales_invoice_id];
        }

        return $rows;
    }

    private function purchases(): array
    {
        $rows = $this->rows('purchase_orders', ['subtotal', 'discount', 'tax', 'total'], ['order_date', 'received_date'], query: fn ($q) => $q->orderByDesc('order_date')->orderByDesc('id'));
        foreach ($rows as $po) {
            $po->branch = $this->branches[$po->branch_id];
            $po->supplier = $this->suppliers[$po->supplier_id];
            $po->creator = $this->users[$po->created_by];
            $po->payable = null;
        }
        $this->children($rows, 'purchase_order_items', 'purchase_order_id', 'items', ['qty', 'received_qty', 'cost_price', 'discount', 'subtotal']);

        $payables = $this->rows('supplier_payables', ['total_amount', 'paid_amount'], ['due_date', 'created_at'], query: fn ($q) => $q->orderByDesc('id'));
        foreach ($payables as $p) {
            $p->branch = $this->branches[$p->branch_id];
            $p->supplier = $this->suppliers[$p->supplier_id];
            $p->purchase = $rows[$p->purchase_order_id];
            $p->purchase->payable = $p;
        }
        $this->children($payables, 'payable_payments', 'supplier_payable_id', 'payments', ['amount'], ['payment_date']);
        $this->loaded['payables'] = $payables;

        return $rows;
    }

    private function payables(): array
    {
        $this->purchases;

        return $this->loaded['payables'];
    }

    private function expenses(): array
    {
        $rows = $this->rows('expenses', ['amount'], ['expense_date']);
        foreach ($rows as $e) {
            $e->branch = $this->branches[$e->branch_id];
        }

        return $rows;
    }

    private function transfers(): array
    {
        $rows = $this->rows('stock_transfers', dates: ['transfer_date'], query: fn ($q) => $q->orderByDesc('transfer_date')->orderByDesc('id'));
        foreach ($rows as $t) {
            $t->from = $this->branches[$t->from_branch_id];
            $t->to = $this->branches[$t->to_branch_id];
            $t->creator = $this->users[$t->created_by];
        }
        $this->children($rows, 'stock_transfer_items', 'stock_transfer_id', 'items', ['qty']);

        return $rows;
    }

    /** Terbaru lebih dulu. */
    private function opnames(): array
    {
        $rows = $this->rows('stock_opnames', dates: ['decided_at', 'created_at'], query: fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id'));
        foreach ($rows as $o) {
            $o->branch = $this->branches[$o->branch_id];
            $o->creator = $this->users[$o->created_by];
            $o->decider = $o->decided_by ? $this->users[$o->decided_by] : null;
        }
        $this->children($rows, 'stock_opname_items', 'stock_opname_id', 'items', ['system_qty', 'counted_qty', 'diff']);

        return $rows;
    }

    /** Terbaru lebih dulu, dengan saldo berjalan per cabang + varian. */
    private function movements(): array
    {
        $rows = $this->rows('stock_movements', ['qty', 'unit_cost'], ['occurred_at'], query: fn ($q) => $q->orderBy('occurred_at')->orderBy('id'));
        $numbers = [
            'purchase_order' => DB::table('purchase_orders')->pluck('po_number', 'id'), 'sales_invoice' => DB::table('sales_invoices')->pluck('invoice_number', 'id'),
            'stock_transfer' => DB::table('stock_transfers')->pluck('transfer_number', 'id'), 'stock_opname' => DB::table('stock_opnames')->pluck('opname_number', 'id'),
        ];
        $balance = [];
        foreach ($rows as $m) {
            $key = "$m->branch_id-$m->variant_id";
            $m->balance = $balance[$key] = ($balance[$key] ?? 0) + $m->qty;
            $m->branch = $this->branches[$m->branch_id];
            $m->variant = $this->variants[$m->variant_id];
            $m->user = $this->users[$m->created_by];
            $m->reference = $numbers[$m->reference_type][$m->reference_id] ?? ($m->reference_type === 'stock_opname' ? 'OPN-'.$m->occurred_at->format('ymd') : '–');
            $m->reference_type = Store::REFERENCES[$m->reference_type];
        }

        return array_reverse($rows, true);
    }

    private function supplierPrices(): array
    {
        $previous = [];
        $rows = $this->rows('supplier_prices', ['cost_price'], ['effective_date'], query: fn ($q) => $q->orderBy('effective_date')->orderBy('id'));
        foreach ($rows as $p) {
            $key = "$p->supplier_id-$p->variant_id";
            $p->previous_price = $previous[$key] ?? null;
            $previous[$key] = $p->cost_price;
            $p->supplier = $this->suppliers[$p->supplier_id];
            $p->variant = $this->variants[$p->variant_id];
        }

        return array_values($rows);
    }

    private function sellingPriceLogs(): array
    {
        $out = [];
        foreach (DB::table('audit_logs')->where('action', 'ubah_harga_jual')->orderBy('created_at')->orderBy('id')->get() as $l) {
            $out[] = (object) [
                'variant_id' => $l->subject_id, 'old_price' => json_decode($l->old_values)->nilai, 'new_price' => json_decode($l->new_values)->nilai,
                'changed_at' => Carbon::parse($l->created_at), 'user' => $this->users[$l->user_id],
            ];
        }

        return $out;
    }

    private function audits(): array
    {
        // Nilai angka adalah Rupiah, selain itu teks apa adanya
        $text = function (?string $json) {
            $value = $json === null ? null : (json_decode($json)->nilai ?? null);

            return is_int($value) || is_float($value) ? rupiah($value) : $value;
        };
        $rows = $this->rows('audit_logs', dates: ['created_at'], query: fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id')->limit(5000));
        foreach ($rows as $a) {
            $a->user_name = $a->user_id ? $this->users[$a->user_id]->name : 'Tidak dikenal';
            $a->subject = $a->subject_label;
            $a->old_values = $text($a->old_values);
            $a->new_values = $text($a->new_values);
        }

        return $rows;
    }
}
