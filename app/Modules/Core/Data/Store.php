<?php

namespace App\Modules\Core\Data;

use App\Modules\Core\Support\BranchContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pintu tunggal untuk membaca data. Setiap kumpulan transaksi sudah dibatasi ke
 * cabang aktif, dan untuk peran Sales dibatasi ke transaksi miliknya sendiri.
 * Penulisan data ada di service tiap modul, lewat Store::write().
 */
class Store
{
    /** Kode dokumen sumber di stock_movements => label yang dibaca pengguna. */
    public const REFERENCES = [
        'opening' => 'Stok awal', 'purchase_order' => 'Pembelian', 'sales_invoice' => 'Penjualan', 'stock_transfer' => 'Transfer', 'stock_opname' => 'Stok opname',
    ];

    private static ?Snapshot $data = null;

    public static function data(): Snapshot
    {
        return self::$data ??= new Snapshot;
    }

    public static function flush(): void
    {
        self::$data = null;
    }

    /** Satu aksi = satu transaksi database. Bila ada yang gagal, tidak ada yang tersimpan. */
    public static function write(callable $action): mixed
    {
        try {
            return DB::transaction($action, 3);
        } finally {
            self::flush();
        }
    }

    private static function scoped(array $rows): Collection
    {
        $branch = BranchContext::id();

        return collect($rows)->when($branch, fn ($c) => $c->where('branch_id', $branch));
    }

    private static function ownEmployee(): ?int
    {
        $user = auth()->user();

        // 0 tidak cocok dengan karyawan mana pun: akun Sales tanpa tautan tidak melihat apa-apa
        return $user?->role === 'sales' ? ($user->employee_id ?? 0) : null;
    }

    private static function owned(array $rows, callable $employee): Collection
    {
        $own = self::ownEmployee();

        return self::scoped($rows)->when($own !== null, fn ($c) => $c->filter(fn ($r) => $employee($r) === $own));
    }

    public static function invoices(): Collection
    {
        return self::owned(self::data()->invoices, fn ($i) => $i->salesperson_employee_id);
    }

    public static function deliveries(): Collection
    {
        return self::owned(self::data()->deliveries, fn ($d) => $d->invoice->salesperson_employee_id);
    }

    public static function commissions(): Collection
    {
        return self::owned(self::data()->commissions, fn ($c) => $c->employee_id);
    }

    public static function purchases(): Collection
    {
        return self::scoped(self::data()->purchases);
    }

    public static function payables(): Collection
    {
        return self::scoped(self::data()->payables);
    }

    public static function expenses(): Collection
    {
        return self::scoped(self::data()->expenses);
    }

    public static function movements(): Collection
    {
        return self::scoped(self::data()->movements);
    }

    public static function opnames(): Collection
    {
        return self::scoped(self::data()->opnames);
    }

    public static function transfers(): Collection
    {
        $branch = BranchContext::id();

        return collect(self::data()->transfers)
            ->when($branch, fn ($c) => $c->filter(fn ($t) => $t->from_branch_id === $branch || $t->to_branch_id === $branch));
    }

    /** Satu baris per cabang + varian. */
    public static function stocks(): Collection
    {
        $data = self::data();
        $rows = [];
        foreach ($data->stock as $branchId => $variants) {
            foreach ($variants as $variantId => $qty) {
                $v = $data->variants[$variantId];
                if (! $v->is_active && $qty == 0) {
                    continue;
                }
                $rows[] = (object) [
                    'branch_id' => $branchId, 'branch' => $data->branches[$branchId], 'variant_id' => $variantId, 'variant' => $v,
                    'qty_on_hand' => $qty, 'min_stock' => $v->min_stock, 'status' => $qty <= 0 ? 'habis' : ($qty <= $v->min_stock ? 'menipis' : 'aman'),
                ];
            }
        }

        return self::scoped($rows);
    }

    public static function stockByVariant(): Collection
    {
        return self::stocks()->groupBy('variant_id')->map(fn ($g) => $g->sum('qty_on_hand'));
    }

    /**
     * Varian untuk combobox, dengan stok per cabang yang boleh dilihat pengguna.
     * Harga modal hanya disertakan bila pengguna berhak, sehingga tidak pernah
     * terkirim ke browser peran lain.
     */
    public static function variantOptions(bool $withCost = false, bool $withMargin = false): array
    {
        $stocks = self::stocks()->groupBy('variant_id')->map(fn ($g) => $g->pluck('qty_on_hand', 'branch_id'));

        return collect(self::data()->variants)->filter(fn ($v) => $v->is_active && $v->product->is_active)->map(fn ($v) => [
            'id' => $v->id, 'label' => $v->product->name, 'short' => self::spec($v), 'hint' => self::spec($v).' · '.$v->sku,
            'unit' => $v->unit, 'thickness' => $v->thickness, 'price' => $v->selling_price, 'stocks' => (object) ($stocks[$v->id] ?? collect())->all(),
        ] + ($withCost ? ['cost' => $v->last_cost_price] : []) + ($withMargin ? ['avg' => $v->average_cost_price, 'target' => $v->target_margin_percent] : []))->values()->all();
    }

    public static function customerOptions(): array
    {
        $owed = [];
        foreach (self::data()->invoices as $i) {
            if (in_array($i->status, ['terkirim', 'sebagian_dibayar'], true)) {
                $owed[$i->customer_id] = ($owed[$i->customer_id] ?? 0) + $i->total - $i->paid_amount;
            }
        }

        return collect(self::data()->customers)->where('is_active', true)->sortBy('name')->map(fn ($c) => [
            'id' => $c->id, 'label' => $c->name, 'hint' => $c->code.' · '.$c->address, 'aside' => $c->payment_term_days ? $c->payment_term_days.' hari' : 'Tunai',
            'term' => $c->payment_term_days, 'address' => $c->address, 'phone' => $c->phone, 'limit' => $c->credit_limit, 'owed' => $owed[$c->id] ?? 0,
        ])->values()->all();
    }

    /** Cabang aktif untuk pilihan form. */
    public static function branchOptions(): array
    {
        return collect(self::data()->branches)->where('is_active', true)->pluck('name', 'id')->all();
    }

    public static function spec(object $v): string
    {
        return implode(' · ', array_filter([$v->thickness ? angka($v->thickness).' mm' : null, $v->size]));
    }
}
