<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :description="tanggal(today(), 'l, j F Y')"><x-slot:actions><x-button icon="clipboard-check" :href="route('stock.opname')">Stok opname</x-button></x-slot:actions></x-page-header>
    <x-stats>
        <x-stat solid icon="package-check" label="Barang akan datang" :value="$incoming->count().' pesanan'" :href="route('purchases.index', ['status' => 'menunggu'])">Catat saat barang tiba</x-stat>
        <x-stat icon="truck" label="Siap dikirim" :value="$ready->count().' surat jalan'" :href="route('deliveries.index', ['status' => 'draft'])">Cetak lalu tandai dikirim</x-stat>
        <x-stat icon="package" label="Stok menipis" :value="$lowStock->count().' varian'" :href="route('stock.index', ['status' => 'menipis'])">Di bawah stok minimum</x-stat>
        @can('stock.transfer')<x-stat icon="arrow-left-right" label="Transfer berjalan" :value="$transfers->count().' transfer'" :href="route('transfers.index')">Draft dan dalam perjalanan</x-stat>@endcan
    </x-stats>
    <x-section title="Barang akan datang" description="Pembelian yang menunggu penerimaan." flush>
        @forelse ($incoming->take(6) as $po)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3.5"><div class="min-w-0"><p><a class="link" href="{{ route('purchases.show', $po->id) }}">{{ $po->po_number }}</a> <span class="ml-1">{{ $po->supplier->name }}</span></p><p class="mt-0.5 text-sm text-ink-2">{{ collect($po->items)->filter(fn ($i) => $i->qty > $i->received_qty)->map(fn ($i) => $i->variant->product->name.' '.angka($i->variant->thickness).' mm × '.angka($i->qty - $i->received_qty))->implode(', ') }}</p></div><x-button size="sm" icon="package-check" :href="route('purchases.receive', $po->id)">Terima barang</x-button></div>
        @empty<x-empty-state icon="inbox" title="Tidak ada barang yang ditunggu" />@endforelse
    </x-section>
    <div class="grid items-start gap-4 lg:grid-cols-2">
        <x-section title="Siap dikirim" flush>
            @forelse ($ready->take(6) as $d)<div class="flex items-center justify-between gap-3 border-t border-line px-5 py-2.5"><p class="min-w-0 truncate"><a class="link" href="{{ route('deliveries.show', $d->id) }}">{{ $d->delivery_number }}</a> <span class="ml-1 text-ink-2">{{ $d->recipient_name }}</span></p><x-button size="sm" icon="printer" :href="route('deliveries.print', $d->id)">Cetak</x-button></div>@empty<x-empty-state icon="circle-check" title="Tidak ada surat jalan draft" />@endforelse
        </x-section>
        <x-section title="Belum dikonfirmasi diterima" flush><x-slot:actions><a class="link" href="{{ route('deliveries.index', ['status' => 'tertunda']) }}">Lihat semua ({{ $late->count() }})</a></x-slot:actions> @include('dashboard.late')</x-section>
    </div>
    <x-section title="Stok menipis" flush><x-slot:actions><a class="link" href="{{ route('stock.index', ['status' => 'menipis']) }}">Lihat semua ({{ $lowStock->count() }})</a></x-slot:actions> @include('dashboard.low-stock')</x-section>
</x-app-layout>
