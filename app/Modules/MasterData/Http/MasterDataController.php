<?php

namespace App\Modules\MasterData\Http;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Table;
use App\Modules\MasterData\Services\ProductService;
use App\Modules\Reporting\Services\Metrics;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterDataController
{
    private function branchOptions(): array
    {
        return collect(Store::data()->branches)->pluck('name', 'id')->all();
    }

    private function optional(array $rows, ?int $id): ?object
    {
        return $id ? ($rows[$id] ?? abort(404)) : null;
    }

    private static function active(Table $table): Table
    {
        return $table->filter('aktif', 'Status', ['1' => 'Aktif', '0' => 'Nonaktif'], fn ($r, $v) => $r->is_active === ($v === '1'));
    }

    public function products()
    {
        $stock = Store::stockByVariant();
        $rows = collect(Store::data()->products)->each(function ($p) use ($stock) {
            $p->stock = collect($p->variants)->sum(fn ($v) => $stock[$v->id] ?? 0);
            $p->skus = collect($p->variants)->pluck('sku')->implode(' ');
        });
        $table = self::active(Table::make($rows, 'produk')
            ->columns([['Produk', 'name', 'sort' => true], ['Kategori', 'category.name', 'sort' => true], ['Merek', 'brand', 'class' => 'max-lg:hidden'], ['Varian', null], ['Harga jual', null, 'class' => 'num max-lg:hidden'], ['Stok', 'stock', 'sort' => true, 'class' => 'num']])
            ->search('name', 'category.name', 'brand', 'skus')->filter('kategori', 'Kategori', collect(Store::data()->categories)->pluck('name', 'id')->all(), 'category_id'))
            ->sortBy('name')->build();

        return view('master.products', compact('table'));
    }

    public function product(int $id)
    {
        return view('master.product', ['p' => $this->optional(Store::data()->products, $id) ?? abort(404), 'stock' => Store::stockByVariant()]);
    }

    public function productForm(?int $id = null)
    {
        return view('master.product-form', [
            'p' => $this->optional(Store::data()->products, $id),
            'categories' => collect(Store::data()->categories)->pluck('name', 'id')->all(), 'units' => collect(Store::data()->units)->pluck('name', 'name')->all(),
        ]);
    }

    public function prices()
    {
        $latest = Metrics::priceChanges()->keyBy('variant_id');
        $rows = collect(Store::data()->variants)->where('is_active', true)->each(function ($v) use ($latest) {
            $v->margin = margin_persen($v->selling_price, $v->last_cost_price);
            $v->gap = $v->margin - $v->target_margin_percent;
            $v->change = $latest[$v->id]->change ?? null;
        });
        $table = Table::make($rows, 'harga-margin')
            ->columns([['Varian', 'product.name', 'sort' => true, 'export' => fn ($v) => $v->product->name.' '.Store::spec($v)], ['Harga beli terakhir', 'last_cost_price', 'sort' => true, 'class' => 'num'], ['Rata-rata', 'average_cost_price', 'class' => 'num max-2xl:hidden'], ['Perubahan 30 hari', 'change', 'class' => 'num max-lg:hidden'], ['Harga jual', 'selling_price', 'sort' => true, 'class' => 'num'], ['Margin', 'margin', 'sort' => true, 'class' => 'num', 'export' => fn ($v) => round($v->margin, 2)], ['Target', 'target_margin_percent', 'class' => 'num'], ['']])
            ->search('product.name', 'sku', 'size', 'thickness')
            ->filter('margin', 'Margin', ['kurang' => 'Di bawah target', 'cukup' => 'Sesuai target'], fn ($v, $f) => ($v->gap < -0.05) === ($f === 'kurang'))
            ->filter('kategori', 'Kategori', collect(Store::data()->categories)->pluck('name', 'id')->all(), 'product.category_id')
            ->sortBy('gap')->build();

        return view('master.prices', ['table' => $table, 'below' => $rows->filter(fn ($v) => $v->gap < -0.05)->count(), 'total' => $rows->count()]);
    }

    public function price(int $id)
    {
        $v = $this->optional(Store::data()->variants, $id) ?? abort(404);

        return view('master.price', [
            'v' => $v, 'history' => collect(Store::data()->supplierPrices)->where('variant_id', $id)->reverse()->values(),
            'selling' => collect(Store::data()->sellingPriceLogs)->where('variant_id', $id)->reverse()->take(5),
        ]);
    }

    public function categories()
    {
        $products = collect(Store::data()->products)->countBy('category_id');

        return view('master.categories', ['categories' => Store::data()->categories, 'units' => Store::data()->units, 'products' => $products]);
    }

    public function suppliers()
    {
        $owed = Store::payables()->where('status', '!=', 'paid')->groupBy('supplier_id')->map(fn ($g) => $g->sum(fn ($p) => $p->total_amount - $p->paid_amount));
        $rows = collect(Store::data()->suppliers)->each(fn ($s) => $s->owed = $owed[$s->id] ?? 0);
        $table = self::active(Table::make($rows, 'supplier')->columns([['Supplier', 'name', 'sort' => true], ['Kontak', 'contact_person'], ['Telepon', 'phone', 'class' => 'max-lg:hidden'], ['Termin', 'payment_term_days', 'sort' => true, 'class' => 'num max-lg:hidden'], ['Utang berjalan', 'owed', 'sort' => true, 'class' => 'num'], ['']])->search('name', 'contact_person', 'phone', 'address'))->sortBy('name')->build();

        return view('master.suppliers', compact('table'));
    }

    public function supplier(int $id)
    {
        return view('master.supplier', [
            's' => $this->optional(Store::data()->suppliers, $id) ?? abort(404),
            'purchases' => Store::purchases()->where('supplier_id', $id)->take(6),
            'prices' => collect(Store::data()->supplierPrices)->where('supplier_id', $id)->reverse()->take(8),
        ]);
    }

    public function supplierForm(?int $id = null)
    {
        return view('master.supplier-form', ['s' => $this->optional(Store::data()->suppliers, $id)]);
    }

    public function customers()
    {
        $money = auth()->user()->can('customers.manage');
        $owed = $money ? Metrics::receivables()->rows->groupBy('customer_id')->map(fn ($g) => $g->sum(fn ($i) => $i->total - $i->paid_amount)) : [];
        $rows = collect(Store::data()->customers)->each(fn ($c) => $c->owed = $owed[$c->id] ?? 0);
        $table = self::active(Table::make($rows, 'pelanggan')->columns([['Pelanggan', 'name', 'sort' => true], ['Kode', 'code'], ['Telepon', 'phone', 'class' => 'max-lg:hidden'], ['Alamat', 'address', 'class' => $money ? 'max-2xl:hidden' : 'max-lg:hidden'], $money ? ['Termin', 'payment_term_days', 'class' => 'num max-xl:hidden'] : null, $money ? ['Piutang', 'owed', 'sort' => true, 'class' => 'num'] : null, $money ? ['Batas kredit', 'credit_limit', 'class' => 'num max-lg:hidden'] : null, ['Status', null], $money ? [''] : null])->search('name', 'code', 'phone', 'address'))->sortBy('name')->build();

        return view('master.customers', compact('table', 'money'));
    }

    public function customer(int $id)
    {
        return view('master.customer', [
            'c' => $this->optional(Store::data()->customers, $id) ?? abort(404), 'money' => auth()->user()->can('customers.manage'),
            'invoices' => Store::invoices()->where('customer_id', $id)->take(8),
        ]);
    }

    public function customerForm(?int $id = null)
    {
        return view('master.customer-form', ['c' => $this->optional(Store::data()->customers, $id)]);
    }

    public function employees()
    {
        $table = self::active(Table::make(Store::data()->employees, 'karyawan')->columns([['Nama', 'name', 'sort' => true], ['Jabatan', 'position', 'sort' => true], BranchContext::multi() ? ['Cabang', 'branch.name'] : null, ['Telepon', 'phone', 'class' => 'max-lg:hidden'], ['Komisi', 'commission_rate', 'class' => 'num'], ['Bergabung', 'joined_at', 'sort' => true, 'class' => 'max-lg:hidden'], ['Akun', null, 'class' => 'max-lg:hidden']])->search('name', 'position', 'phone'));
        if (BranchContext::multi()) {
            $table->filter('cabang', 'Cabang', $this->branchOptions(), 'branch_id');
        }
        $table = $table->sortBy('name')->build();

        return view('master.employees', compact('table'));
    }

    public function employeeForm(?int $id = null)
    {
        return view('master.employee-form', ['e' => $this->optional(Store::data()->employees, $id), 'branches' => $this->branchOptions()]);
    }

    /** Simpan satu baris master; id kosong berarti data baru. */
    private function put(string $table, array $in, ?int $id): int
    {
        if ($id && DB::table($table)->where('id', $id)->doesntExist()) {
            abort(404);
        }

        return Store::write(fn () => $id ? tap($id, fn () => Ledger::update($table, $id, $in)) : Ledger::insert($table, $in));
    }

    public function saveProduct(?int $id = null)
    {
        $in = Input::validate([
            'name' => ['required', 'string', 'max:255'], 'category_id' => ['required', 'exists:categories,id'], 'brand' => ['nullable', 'string', 'max:255'], 'base_unit' => ['required', 'exists:units,name'], 'min_stock' => ['required', 'numeric', 'min:0'], 'description' => ['nullable', 'string', 'max:1000'],
            'variants' => ['required', 'array', 'min:1', 'max:100'], 'variants.*.id' => ['nullable', 'integer'], 'variants.*.thickness' => ['required', 'numeric', 'gt:0', 'max:999'], 'variants.*.size' => ['required', 'string', 'max:50'], 'variants.*.sku' => ['nullable', 'string', 'max:50'],
            'variants.*.price' => ['required', 'integer', 'min:1'], 'variants.*.target' => ['nullable', 'numeric', 'min:0', 'max:95'],
        ], json: ['variants']);
        if ($id) {
            $this->optional(Store::data()->products, $id);
        }
        $variants = $in['variants'];
        unset($in['variants']);
        $new = ProductService::save($in + ['is_active' => request()->boolean('is_active')], $variants, $id);

        return Reply::ok("Produk {$in['name']} tersimpan.", route('products.show', $new));
    }

    public function savePrice(int $id)
    {
        $v = $this->optional(Store::data()->variants, $id) ?? abort(404);
        $in = Input::validate(['price' => ['required', 'integer', 'min:1'], 'target' => ['required', 'numeric', 'min:0', 'max:95']], ['price']);
        ProductService::price($v, $in['price'], $in['target']);

        return Reply::ok("Harga {$v->product->name} ".Store::spec($v).' menjadi '.rupiah($in['price']).'.');
    }

    public function saveCategory()
    {
        $in = Input::validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name'], 'description' => ['nullable', 'string', 'max:255']]);
        $this->put('categories', $in + ['slug' => str($in['name'])->slug()->value()], null);

        return Reply::ok("Kategori {$in['name']} ditambahkan.");
    }

    public function saveUnit()
    {
        $in = Input::validate(['name' => ['required', 'string', 'max:20', 'unique:units,name'], 'description' => ['nullable', 'string', 'max:255']]);
        $this->put('units', $in, null);

        return Reply::ok("Satuan {$in['name']} ditambahkan.");
    }

    public function saveSupplier(?int $id = null)
    {
        $in = Input::validate(['name' => ['required', 'string', 'max:255'], 'contact_person' => ['required', 'string', 'max:255'], 'phone' => ['required', 'string', 'max:50'], 'address' => ['nullable', 'string', 'max:500'], 'payment_term_days' => ['required', 'integer', 'min:0', 'max:365']]);
        $this->put('suppliers', $in + ['is_active' => request()->boolean('is_active')], $id);

        return Reply::ok("Supplier {$in['name']} tersimpan.");
    }

    public function saveCustomer(?int $id = null)
    {
        $in = Input::validate(['name' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:30', Rule::unique('customers')->ignore($id)], 'phone' => ['required', 'string', 'max:50'], 'address' => ['required', 'string', 'max:500'], 'payment_term_days' => ['required', 'integer', 'min:0', 'max:365'], 'credit_limit' => ['integer', 'min:0']], ['credit_limit']);
        $in['code'] = ($in['code'] ?? null) ?: sprintf('PLG-%03d', DB::table('customers')->max('id') + 1);
        $this->put('customers', $in + ['is_active' => request()->boolean('is_active')], $id);

        return Reply::ok("Pelanggan {$in['name']} tersimpan.");
    }

    public function saveEmployee(?int $id = null)
    {
        $in = Input::validate(['name' => ['required', 'string', 'max:255'], 'position' => ['required', 'string', 'max:100'], 'branch_id' => ['required', 'exists:branches,id'], 'phone' => ['required', 'string', 'max:50'], 'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'], 'joined_at' => ['required', 'date_format:Y-m-d']]);
        $this->put('employees', $in + ['is_active' => request()->boolean('is_active')], $id);

        return Reply::ok("Karyawan {$in['name']} tersimpan.");
    }
}
