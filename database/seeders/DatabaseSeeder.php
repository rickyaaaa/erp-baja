<?php

namespace Database\Seeders;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Demo\DemoDataset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Memuat 12 bulan data contoh, relatif terhadap hari ini. Semua data lama diganti. */
class DatabaseSeeder extends Seeder
{
    private const TABLES = [
        'audit_logs', 'settings', 'document_sequences', 'stock_opname_items', 'stock_opnames', 'stock_transfer_items', 'stock_transfers', 'expenses', 'commission_records', 'delivery_note_items', 'delivery_notes',
        'receivable_payments', 'sales_invoice_items', 'sales_invoices', 'payable_payments', 'supplier_payables', 'supplier_prices', 'purchase_order_items', 'purchase_orders',
        'stock_movements', 'stocks', 'product_variants', 'products', 'units', 'categories', 'suppliers', 'customers', 'employees', 'users', 'branches',
    ];

    private array $rows = [];

    public function run(): void
    {
        $password = config('retailops.demo_account_password');
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Atur DEMO_ACCOUNT_PASSWORD dengan 12–72 byte sebelum mengisi data contoh.');
        }
        if (app()->isProduction() && DB::table('branches')->exists()) {
            throw new RuntimeException('Data contoh di produksi hanya dapat diisi pada database baru.');
        }

        $data = new DemoDataset;
        $this->master($data, Hash::make($password));
        $this->transactions($data);

        Schema::disableForeignKeyConstraints();
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }
            foreach ($this->rows as $table => $rows) {
                // SQLite membatasi jumlah parameter per perintah
                foreach (array_chunk($rows, intdiv(900, count($rows[0]))) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });
        Schema::enableForeignKeyConstraints();
        $this->rows = [];
        Store::flush();
    }

    private function add(string $table, array $row, mixed $at = null): void
    {
        $at ??= now();
        $this->rows[$table][] = $row + ['created_at' => $at] + ($table === 'audit_logs' ? [] : ['updated_at' => $at]);
    }

    private function pick(object $row, string $keys): array
    {
        $out = [];
        foreach (explode(' ', $keys) as $k) {
            $out[$k] = $row->$k;
        }

        return $out;
    }

    private function master(DemoDataset $d, string $passwordHash): void
    {
        foreach ($d->branches as $b) {
            $this->add('branches', (array) $b);
        }
        foreach ($d->users as $u) {
            $this->add('users', $this->pick($u, 'id name email role branch_id is_active must_change_password last_login_at last_login_ip') + ['password' => $passwordHash]);
        }
        foreach ($d->employees as $e) {
            $this->add('employees', $this->pick($e, 'id branch_id user_id name position phone commission_rate is_active joined_at'));
        }
        foreach ($d->customers as $c) {
            $this->add('customers', (array) $c);
        }
        foreach ($d->suppliers as $s) {
            $this->add('suppliers', (array) $s);
        }
        foreach ($d->categories as $c) {
            $this->add('categories', (array) $c);
        }
        foreach ($d->units as $u) {
            $this->add('units', (array) $u);
        }
        foreach ($d->products as $p) {
            $this->add('products', $this->pick($p, 'id category_id name brand base_unit min_stock description is_active'));
        }
        foreach ($d->variants as $v) {
            $this->add('product_variants', $this->pick($v, 'id product_id sku barcode thickness size unit last_cost_price average_cost_price selling_price target_margin_percent is_active'));
        }
        foreach ($d->sequence as $key => $last) {
            [$type, $branch, $year] = explode('-', $key);
            $this->add('document_sequences', ['type' => $type, 'branch_id' => $branch, 'year' => $year, 'last' => $last]);
        }
    }

    private function transactions(DemoDataset $d): void
    {
        $ids = ['Pembelian' => [], 'Penjualan' => [], 'Transfer' => [], 'Stok opname' => []];
        $status = fn ($p) => $this->pick($p, 'payment_date amount method reference_number note') + ['created_by' => $p->user->id];

        foreach (array_reverse($d->purchases, true) as $po) {
            $ids['Pembelian'][$po->po_number] = $po->id;
            $this->add('purchase_orders', $this->pick($po, 'id branch_id supplier_id po_number order_date received_date status subtotal discount tax total note') + ['payment_term_days' => $po->supplier->payment_term_days, 'created_by' => $po->creator->id], $po->order_date);
            foreach ($po->items as $i) {
                $this->add('purchase_order_items', ['purchase_order_id' => $po->id] + $this->pick($i, 'variant_id qty received_qty cost_price discount subtotal'), $po->order_date);
            }
        }
        foreach (array_reverse($d->payables, true) as $p) {
            $this->add('supplier_payables', $this->pick($p, 'id branch_id supplier_id payable_number total_amount paid_amount due_date status') + ['purchase_order_id' => $p->purchase->id], $p->created_at);
            foreach ($p->payments as $pay) {
                $this->add('payable_payments', ['supplier_payable_id' => $p->id] + $status($pay), $pay->payment_date);
            }
        }
        foreach ($d->supplierPrices as $p) {
            $this->add('supplier_prices', $this->pick($p, 'supplier_id variant_id cost_price effective_date') + ['source_purchase_id' => $p->purchase->id], $p->effective_date);
        }

        foreach (array_reverse($d->invoices, true) as $i) {
            $ids['Penjualan'][$i->invoice_number] = $i->id;
            $this->add('sales_invoices', $this->pick($i, 'id branch_id customer_id invoice_number invoice_date due_date salesperson_employee_id subtotal discount tax total total_cost paid_amount status note') + ['created_by' => $i->creator->id], $i->invoice_date);
            foreach ($i->items as $x) {
                $this->add('sales_invoice_items', ['sales_invoice_id' => $i->id] + $this->pick($x, 'variant_id qty unit_price cost_price_snapshot discount subtotal'), $i->invoice_date);
            }
            foreach ($i->payments as $pay) {
                $this->add('receivable_payments', ['sales_invoice_id' => $i->id] + $status($pay), $pay->payment_date);
            }
        }
        foreach (array_reverse($d->deliveries, true) as $n) {
            $this->add('delivery_notes', $this->pick($n, 'id branch_id delivery_number delivery_date recipient_name address driver_name vehicle_number status printed_count note') + ['sales_invoice_id' => $n->invoice->id, 'created_by' => $n->invoice->creator->id], $n->delivery_date);
            foreach ($n->items as $x) {
                $this->add('delivery_note_items', ['delivery_note_id' => $n->id, 'variant_id' => $x->variant->id, 'qty' => $x->qty, 'note' => $x->note], $n->delivery_date);
            }
        }
        foreach (array_reverse($d->commissions) as $c) {
            $closed = $c->invoice->invoice_date->copy()->addMonthNoOverflow()->startOfMonth()->setTime(10, 0);
            $this->add('commission_records', $this->pick($c, 'id employee_id branch_id sale_amount commission_rate commission_amount period status') + [
                'sales_invoice_id' => $c->invoice->id, 'approved_at' => $c->status === 'pending' ? null : $closed, 'paid_at' => $c->status === 'paid' ? $closed->copy()->addDays(4) : null,
            ], $c->invoice->invoice_date);
        }
        foreach ($d->expenses as $e) {
            $this->add('expenses', $this->pick($e, 'id branch_id category description amount expense_date') + ['created_by' => $e->creator->id], $e->expense_date);
        }
        foreach (array_reverse($d->transfers, true) as $t) {
            $ids['Transfer'][$t->transfer_number] = $t->id;
            $this->add('stock_transfers', $this->pick($t, 'id from_branch_id to_branch_id transfer_number transfer_date status note') + ['created_by' => $t->creator->id], $t->transfer_date);
            foreach ($t->items as $i) {
                $this->add('stock_transfer_items', ['stock_transfer_id' => $t->id, 'variant_id' => $i->variant->id, 'qty' => $i->qty], $t->transfer_date);
            }
        }

        foreach ($d->opnames as $o) {
            $ids['Stok opname'][$o->opname_number] = $o->id;
            $this->add('stock_opnames', $this->pick($o, 'id branch_id opname_number status decided_at') + ['rejection_reason' => null, 'created_by' => $o->creator->id, 'decided_by' => $o->decider?->id], $o->created_at);
            foreach ($o->items as $i) {
                $this->add('stock_opname_items', ['stock_opname_id' => $o->id, 'variant_id' => $i->variant->id] + $this->pick($i, 'system_qty counted_qty diff reason'), $o->created_at);
            }
        }

        $last = [];
        $moves = collect($d->movements)->reverse()->each(fn ($m) => $m->occurred_at = $m->occurred_at->min(now()))->sortBy(fn ($m) => $m->occurred_at->timestamp);
        foreach ($moves as $m) {
            $last["$m->branch_id-$m->variant_id"] = $m->occurred_at;
            $this->add('stock_movements', $this->pick($m, 'branch_id variant_id type qty unit_cost note occurred_at') + ['reference_type' => array_search($m->reference_type, Store::REFERENCES), 'reference_id' => $ids[$m->reference_type][$m->reference] ?? null, 'created_by' => $m->user->id], $m->occurred_at);
        }
        foreach ($d->stock as $branch => $variants) {
            foreach ($variants as $variant => $qty) {
                $this->add('stocks', ['branch_id' => $branch, 'variant_id' => $variant, 'qty_on_hand' => $qty, 'last_movement_at' => $last["$branch-$variant"]]);
            }
        }

        foreach (collect($d->audits)->sortBy('created_at') as $a) {
            $this->add('audit_logs', [
                'user_id' => $a->user?->id, 'action' => $a->action, 'subject_type' => $a->subject_type, 'subject_id' => $a->subject_id, 'subject_label' => $a->subject,
                'old_values' => $a->old_values === null ? null : json_encode(['nilai' => $a->old_values]), 'new_values' => $a->new_values === null ? null : json_encode(['nilai' => $a->new_values]), 'ip_address' => $a->ip_address,
            ], $a->created_at);
        }
    }
}
