@php
    $margin = auth()->user()->can('view-margin');
    $rows = $p ? collect($p->variants)->where('is_active', true)->values()->map(fn ($v) => ['key' => $v->id, 'id' => $v->id, 'thickness' => $v->thickness, 'size' => $v->size, 'sku' => $v->sku, 'price' => $v->selling_price] + ($margin ? ['target' => $v->target_margin_percent] : []))->all() : [['key' => 0, 'id' => null, 'thickness' => null, 'size' => '', 'sku' => '', 'price' => 0, 'target' => config('retailops.target_margin')]];
    $title = $p ? 'Ubah '.$p->name : 'Produk baru';
@endphp
<x-app-layout :title="$title" :crumbs="['Produk & varian' => route('products.index')]">
    <x-form :action="route('products.save', $p?->id)" class="page"
        x-data="{ rows: {{ Js::from($rows) }}, next: 100000, get payload() { return JSON.stringify(this.rows.map(({ id, thickness, size, sku, price, target }) => ({ id, thickness, size, sku, price, target }))) }, add() { const last = this.rows.at(-1); this.rows.push({ ...last, key: this.next++, id: null, thickness: null, sku: '', price: 0 }); this.$nextTick(() => this.$root.querySelector('[data-variant]:last-of-type input')?.focus()) },
            duplicate(r) { return this.rows.some((x) => x !== r && x.thickness && x.thickness === r.thickness && x.size === r.size) } }"
        @validate="if (rows.some((r) => duplicate(r))) { $event.preventDefault(); window.toast('Ada varian dengan ketebalan dan ukuran yang sama.', 'danger') }">
        <x-page-header :title="$title" />
        <input type="hidden" name="variants" :value="payload">
        <x-form-section title="Produk" description="Informasi yang sama untuk semua varian.">
            <x-input label="Nama produk" name="name" :value="$p?->name" wrap="sm:col-span-2" /><x-select label="Kategori" name="category_id" :options="$categories" :value="$p?->category_id" placeholder="Pilih kategori" /><x-input label="Merek" name="brand" :value="$p?->brand" optional />
            <x-select label="Satuan" name="base_unit" :options="$units" :value="$p?->base_unit ?? 'lembar'" /><x-input label="Stok minimum" name="min_stock" type="number" min="0" :value="$p?->min_stock ?? 10" hint="Peringatan muncul saat stok menyentuh angka ini." />
            <x-textarea label="Keterangan" name="description" :value="$p?->description" optional wrap="sm:col-span-2" /><x-toggle label="Produk aktif" name="is_active" :checked="$p?->is_active ?? true" hint="Produk nonaktif tidak muncul di form transaksi." class="sm:col-span-2" />
        </x-form-section>
        <section class="card">
            <div class="card-head"><div><h2 class="text-lg">Varian</h2><p class="text-sm text-ink-2">Satu baris untuk tiap kombinasi ketebalan dan ukuran.</p></div></div>
            <template x-for="(row, i) in rows" :key="row.key">
                <div data-variant class="grid grid-cols-2 items-end gap-3 border-t border-line px-5 py-3.5 lg:grid-cols-(--cols)" style="--cols: 90px minmax(110px, 1fr) minmax(130px, 1fr) 150px {{ $margin ? '90px ' : '' }}40px" :class="i > 0 && 'lg:[&_.label]:sr-only'">
                    <label class="field"><span class="label">Tebal (mm)</span><input type="number" step="0.01" min="0" class="input text-right tabular-nums" x-model.number="row.thickness" required data-label="Tebal" :aria-invalid="duplicate(row)"></label>
                    <label class="field"><span class="label">Ukuran</span><input class="input" placeholder="120x240" x-model="row.size" required data-label="Ukuran" :aria-invalid="duplicate(row)"></label>
                    <label class="field"><span class="label">SKU</span><input class="input" placeholder="Dibuat otomatis" x-model="row.sku"></label>
                    <label class="field"><span class="label">Harga jual (Rp)</span><input inputmode="numeric" class="input text-right tabular-nums" x-money="row.price" required data-label="Harga jual"></label>
                    @if ($margin)<label class="field"><span class="label">Target (%)</span><input type="number" min="0" max="95" step="0.1" class="input text-right tabular-nums" x-model.number="row.target" required data-label="Target margin"></label>@endif
                    <x-icon-button icon="trash-2" label="Hapus varian" size="md" @click="rows.length > 1 && rows.splice(i, 1)" class="justify-self-end" />
                </div>
            </template>
            <div class="border-t border-line px-5 py-3"><x-button variant="ghost" icon="plus" class="-ml-3" @click="add()">Tambah varian</x-button></div>
        </section>
        <x-form-actions><x-button :href="route('products.index')" variant="ghost">Batal</x-button><x-button type="submit" variant="primary">Simpan produk</x-button></x-form-actions>
    </x-form>
</x-app-layout>
