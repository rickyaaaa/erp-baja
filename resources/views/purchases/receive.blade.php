@php $rows = collect($po->items)->map(fn ($i) => ['left' => $i->qty - $i->received_qty, 'qty' => $i->qty - $i->received_qty])->all(); @endphp
<x-app-layout title="Terima barang" :crumbs="['Pembelian' => route('purchases.index'), $po->po_number => route('purchases.show', $po->id)]">
    <x-form :action="route('purchases.receive.store', $po->id)" class="page" x-data="{ rows: {{ Js::from($rows) }}, get short() { return this.rows.filter((r) => r.qty < r.left).length } }">
        <x-page-header title="Terima barang" :description="$po->supplier->name.'. Stok bertambah setelah disimpan.'"><x-slot:actions><x-button icon="check" @click="rows.forEach((r) => r.qty = r.left)">Isi sesuai pesanan</x-button></x-slot:actions></x-page-header>
        <section class="card">
            <div class="card-head"><h2 class="text-lg">Barang yang datang</h2></div>
            <ul class="border-t border-line">
                @foreach ($po->items as $n => $i)
                    @continue($i->received_qty >= $i->qty)
                    <li class="grid items-center gap-x-6 gap-y-3 border-b border-line px-5 py-3.5 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_160px_160px]">
                        <x-variant :variant="$i->variant" sku />
                        <p class="text-sm text-ink-2 sm:text-right">Dipesan <span class="font-medium text-ink tabular-nums">{{ angka($i->qty) }}</span>@if ($i->received_qty)<br>Sudah diterima <span class="tabular-nums">{{ angka($i->received_qty) }}</span>@endif</p>
                        <div class="field"><label class="sr-only" for="qty-{{ $n }}">Jumlah diterima {{ $i->variant->product->name }}</label><div class="relative"><input id="qty-{{ $n }}" name="qty[{{ $i->id }}]" type="number" min="0" max="{{ $i->qty - $i->received_qty }}" step="any" class="input pr-16 text-right tabular-nums" x-model.number="rows[{{ $n }}].qty" required data-label="Jumlah diterima"><span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-3">{{ $i->variant->unit }}</span></div></div>
                    </li>
                @endforeach
            </ul>
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-input label="Tanggal terima" name="received_date" type="date" :value="today()->format('Y-m-d')" :max="today()->format('Y-m-d')" /><x-input label="Nomor surat jalan supplier" name="supplier_note" optional maxlength="60" />
            <x-input label="Catatan kondisi barang" name="note" optional maxlength="150" wrap="sm:col-span-2" />
            <div class="sm:col-span-2 lg:col-span-4" x-show="short" x-cloak><x-alert variant="warning" title="Diterima sebagian"><span x-text="short"></span> barang kurang dari pesanan. Sisanya tetap terbuka dan bisa diterima nanti.</x-alert></div>
        </section>
        <x-form-actions><x-button :href="route('purchases.show', $po->id)" variant="ghost">Batal</x-button><x-button type="submit" variant="primary" icon="package-check">Simpan penerimaan</x-button></x-form-actions>
    </x-form>
</x-app-layout>
