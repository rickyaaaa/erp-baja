@php $data = $rows->map(fn ($s) => ['id' => $s->variant_id, 'cat' => $s->variant->product->category_id, 'text' => mb_strtolower($s->variant->product->name.' '.App\Modules\Core\Data\Store::spec($s->variant).' '.$s->variant->sku), 'qty' => $s->qty_on_hand, 'count' => null, 'reason' => ''])->all(); @endphp
@php $approve = auth()->user()->can('stock.approve'); @endphp
<x-app-layout title="Stok opname" :crumbs="['Stok' => route('stock.index')]">
    <x-form :action="route('stock.opname.store')" class="page"
        x-data="{ rows: {{ Js::from($data) }}, q: '', cat: '', only: {{ Js::from((int) request('varian') ?: null) }},
            match(r) { return (!this.only || r.id === this.only) && (!this.cat || String(r.cat) === this.cat) && this.q.toLowerCase().split(' ').every((w) => r.text.includes(w)) },
            diff(r) { return r.count === null || r.count === '' ? null : r.count - r.qty },
            get counted() { return this.rows.filter((r) => this.diff(r) !== null) }, get changed() { return this.counted.filter((r) => this.diff(r) !== 0) },
            get payload() { return JSON.stringify(this.counted.map((r) => ({ variant_id: r.id, count: r.count, reason: r.reason }))) } }"
        @validate="if (!counted.length) { $event.preventDefault(); window.toast('Isi hasil hitung minimal satu varian.', 'danger') }">
        <x-page-header title="Stok opname" :description="(App\Modules\Core\Support\BranchContext::multi() ? $branch->name.' · ' : '').tanggal(today(), 'j F Y').'. Isi hanya varian yang dihitung. '.($approve ? 'Stok langsung disesuaikan saat disimpan.' : 'Stok berubah setelah owner menyetujui.')"><x-slot:actions><x-button icon="history" :href="route('opnames.index')">Riwayat opname</x-button></x-slot:actions></x-page-header>
        @foreach ($pending as $p)
            <x-alert variant="warning" :title="$p->opname_number.' menunggu persetujuan owner'">{{ count($p->items) }} varian di dalamnya baru bisa dihitung ulang setelah diputuskan. <a class="link" href="{{ route('opnames.show', $p->id) }}">Lihat opname</a></x-alert>
        @endforeach
        <input type="hidden" name="rows" :value="payload"><input type="hidden" name="branch_id" value="{{ $branch->id }}">
        <section class="card">
        <div class="flex flex-wrap items-center gap-2 p-4 md:px-5">
            <input type="search" class="input min-w-0 flex-1 max-sm:basis-full md:max-w-72" placeholder="Cari produk, SKU, atau ukuran" aria-label="Cari varian" x-model="q" @keydown.enter.prevent>
            <select class="input w-auto" aria-label="Kategori" x-model="cat"><option value="">Kategori: semua</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
            <button type="button" class="btn btn-ghost" x-show="only" x-cloak @click="only = null">Tampilkan semua varian</button>
        </div>
        <div class="li-opname border-y border-line bg-soft px-5 py-2.5 text-xs font-medium text-ink-2 max-lg:hidden" aria-hidden="true"><span>Varian</span><span class="text-right">Stok sistem</span><span class="text-right">Hasil hitung</span><span class="text-right">Selisih</span><span>Alasan</span></div>
        <ul class="max-lg:border-t max-lg:border-line">
            @foreach ($rows as $n => $s)
                <li class="li-opname border-b border-line px-5 py-3" x-show="match(rows[{{ $n }}])">
                    <x-variant :variant="$s->variant" class="max-lg:col-span-2" />
                    <p class="text-sm tabular-nums lg:text-right"><span class="text-ink-2 lg:hidden">Sistem </span>{{ angka($s->qty_on_hand) }} <span class="text-ink-2">{{ $s->variant->unit }}</span></p>
                    @if (isset($locked[$s->variant_id]))
                        <p class="text-sm whitespace-nowrap text-warning lg:text-right" title="Masih menunggu persetujuan di {{ $locked[$s->variant_id] }}">Menunggu owner</p>
                    @else
                        <input type="number" min="0" step="any" inputmode="decimal" class="input text-right tabular-nums" aria-label="Hasil hitung {{ $s->variant->product->name }} {{ App\Modules\Core\Data\Store::spec($s->variant) }}" x-model.number="rows[{{ $n }}].count" data-label="Hasil hitung">
                    @endif
                    <p class="text-sm font-medium tabular-nums max-lg:col-span-2 lg:text-right" :class="(diff(rows[{{ $n }}]) === null ? 'max-lg:hidden ' : '') + (diff(rows[{{ $n }}]) < 0 ? 'text-danger' : diff(rows[{{ $n }}]) > 0 ? 'text-success' : 'text-ink-2')"><span class="font-normal text-ink-2 lg:hidden">Selisih </span><span x-text="diff(rows[{{ $n }}]) === null ? '–' : diff(rows[{{ $n }}]) === 0 ? 'Cocok' : (diff(rows[{{ $n }}]) > 0 ? '+' : '−') + $num(Math.abs(diff(rows[{{ $n }}])))">–</span></p>
                    <div class="field max-lg:col-span-2" x-show="diff(rows[{{ $n }}])" x-cloak><select class="input" aria-label="Alasan selisih" data-label="Alasan" x-model="rows[{{ $n }}].reason" :required="!!diff(rows[{{ $n }}])"><option value="">Pilih alasan</option><option>Selisih hitung fisik</option><option>Barang cacat / karat</option><option>Hilang</option><option>Salah catat sebelumnya</option></select></div>
                </li>
            @endforeach
        </ul>
        <p class="px-4 py-10 text-center text-ink-2" x-show="!rows.some((r) => match(r))" x-cloak>Tidak ada varian yang cocok.</p>
        </section>
        <x-form-actions><p class="mr-auto text-sm text-ink-2"><span class="font-medium text-ink tabular-nums" x-text="counted.length">0</span> dihitung, <span class="font-medium text-ink tabular-nums" x-text="changed.length">0</span> selisih</p><x-button :href="route('stock.index')" variant="ghost" class="max-sm:hidden">Batal</x-button><x-button type="submit" variant="primary">{{ $approve ? 'Simpan dan sesuaikan stok' : 'Kirim ke owner' }}</x-button></x-form-actions>
    </x-form>
</x-app-layout>
