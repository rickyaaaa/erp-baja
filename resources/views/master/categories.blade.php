<x-app-layout title="Kategori & satuan">
    <x-page-header title="Kategori & satuan" description="Dipakai untuk mengelompokkan produk dan mencatat jumlah." />
    <div class="grid items-start gap-4 lg:grid-cols-2">
        @foreach ([['kategori', 'Kategori', $categories, 'Tambah kategori'], ['satuan', 'Satuan', $units, 'Tambah satuan']] as [$key, $title, $rows, $add])
            <section class="card">
                <div class="card-head"><h2 class="text-lg">{{ $title }}</h2><x-button size="sm" icon="plus" :data-open="'modal-'.$key">{{ $add }}</x-button></div>
                <ul class="divide-y divide-line border-t border-line">@foreach ($rows as $r)<li class="flex items-center justify-between gap-4 px-5 py-3"><div class="min-w-0"><p class="font-medium">{{ $r->name }}</p><p class="truncate text-sm text-ink-2">{{ $r->description }}</p></div>@if ($key === 'kategori')<a class="link shrink-0 text-sm" href="{{ route('products.index', ['kategori' => $r->id]) }}">{{ $products[$r->id] ?? 0 }} produk</a>@endif</li>@endforeach</ul>
            </section>
        @endforeach
    </div>
    <x-modal id="modal-kategori" title="Tambah kategori"><x-modal-form :action="route('categories.save')"><x-input label="Nama kategori" name="name" id="kat-nama" wrap="sm:col-span-2" /><x-input label="Keterangan" name="description" id="kat-ket" optional wrap="sm:col-span-2" /></x-modal-form></x-modal>
    <x-modal id="modal-satuan" title="Tambah satuan"><x-modal-form :action="route('units.save')"><x-input label="Nama satuan" name="name" id="sat-nama" placeholder="Contoh: roll" wrap="sm:col-span-2" /><x-input label="Keterangan" name="description" id="sat-ket" optional wrap="sm:col-span-2" /></x-modal-form></x-modal>
</x-app-layout>
