{{--
    Editor baris item (dipakai di dalam x-data="lineEditor(...)").
    mode: sale | purchase. Margin hanya dirender bila gate view-margin lolos.
--}}
@props(['mode' => 'sale'])
@php
    $margin = $mode === 'sale' && auth()->user()->can('view-margin');
    $priceLabel = $mode === 'sale' ? 'Harga jual' : 'Harga beli';
    $locked = $mode === 'sale' && auth()->user()->role === 'sales';
@endphp
<section class="card">
    <input type="hidden" name="items" :value="payload">
    <div class="card-head"><div><h2 class="text-lg">Barang</h2><p class="text-sm text-ink-2">{{ $mode === 'sale' ? (App\Modules\Core\Support\BranchContext::multi() ? 'Stok yang tampil sesuai cabang penjual.' : 'Harga dan stok terisi otomatis saat produk dipilih.') : 'Harga terakhir terisi otomatis, ubah bila supplier memberi harga baru.' }}</p></div></div>
    <div class="li-grid border-y border-line bg-soft px-5 py-2.5 text-xs font-medium text-ink-2 max-lg:hidden" aria-hidden="true">
        <span>Produk</span><span class="text-right">Jumlah</span><span>Satuan</span><span class="text-right">{{ $priceLabel }}</span><span class="text-right">Diskon</span><span class="text-right">Subtotal</span><span></span>
    </div>
    <ol class="max-lg:border-t max-lg:border-line">
        <template x-for="(row, index) in rows" :key="row.key">
            <li class="li-grid border-b border-line px-5 py-3.5" :data-row="row.key" :data-invalid="!!visibleError(row)" :class="visibleError(row) && 'bg-danger-soft/50'">
                <div class="li-wide min-w-0" @choose.stop="pick(row, $event.detail)">
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1"><x-combobox source="variants" label="Produk" :labelled="false" placeholder="Cari nama, SKU, atau ukuran" x-effect="value = row.item?.id ?? null" /></div>
                        <span class="flex lg:hidden"><x-icon-button icon="trash-2" label="Hapus baris" @click="remove(index)" /></span>
                    </div>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-2" x-show="row.item || visibleError(row)">
                        <template x-if="row.item && mode === 'sale'"><span>Stok <span class="font-medium tabular-nums" x-text="$num(onHand(row.item))"></span> <span x-text="row.item.unit"></span></span></template>
                        @if ($margin)
                            <template x-if="row.item && margin(row) !== null"><span :class="belowTarget(row) && 'font-medium text-warning'">Margin <span class="tabular-nums" x-text="pct(margin(row))"></span><span x-show="belowTarget(row)" x-text="`, di bawah target ${pct(row.item.target)}`"></span></span></template>
                        @endif
                        @if ($mode === 'purchase')
                            <template x-if="row.item"><span>Harga terakhir <span class="tabular-nums" x-text="$rp(row.item.cost)"></span><span x-show="Math.abs(costChange(row)) >= 0.05" class="ml-1 font-medium" :class="costChange(row) > 0 ? 'text-danger' : 'text-success'" x-text="(costChange(row) > 0 ? 'naik ' : 'turun ') + pct(Math.abs(costChange(row)))"></span></span></template>
                        @endif
                        <span class="font-medium text-danger" role="alert" x-text="visibleError(row)"></span>
                    </div>
                </div>
                <label class="min-w-0"><span class="label lg:sr-only">Jumlah</span><input data-qty type="number" inputmode="decimal" min="0" step="any" class="input text-right tabular-nums" x-model.number="row.qty" @keydown.enter.prevent="add()"></label>
                <div class="min-w-0"><span class="label lg:hidden">Satuan</span><span class="flex h-10 items-center text-ink-2" x-text="row.item?.unit ?? '–'"></span></div>
                <label class="min-w-0"><span class="label lg:sr-only">{{ $priceLabel }}</span><input inputmode="numeric" class="input text-right tabular-nums" placeholder="0" x-money="row.price" @if ($locked) readonly title="Harga jual mengikuti master" @endif @keydown.enter.prevent="add()"></label>
                <label class="min-w-0"><span class="label lg:sr-only">Diskon</span><input inputmode="numeric" class="input text-right tabular-nums" placeholder="0" x-money="row.discount" @keydown.enter.prevent="add()"></label>
                <div class="li-wide flex min-w-0 items-center justify-between lg:justify-end"><span class="text-sm text-ink-2 lg:hidden">Subtotal</span><span class="flex h-10 items-center font-medium tabular-nums" x-text="$rp(lineTotal(row))"></span></div>
                <div class="flex justify-end max-lg:hidden"><x-icon-button icon="copy" label="Duplikat baris" @click="duplicate(index)" /><x-icon-button icon="trash-2" label="Hapus baris" @click="remove(index)" /></div>
            </li>
        </template>
    </ol>
    <div class="px-5 py-3"><x-button variant="ghost" icon="plus" @click="add()" class="-ml-3">Tambah baris</x-button><span class="ml-2 text-xs text-ink-3 max-md:hidden">atau tekan Enter di kolom jumlah, harga, atau diskon</span></div>
</section>
