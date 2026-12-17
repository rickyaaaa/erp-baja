@php $range = $period->query(); @endphp
<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :description="$period->label().', dibandingkan '.$period->previous()->label()"><x-slot:actions><x-period-filter :period="$period" /></x-slot:actions></x-page-header>

    <x-stats three>
        <x-stat solid icon="receipt-text" label="Penjualan" :value="rupiah($sales)" :href="route('sales.index', $range)">@if ($salesChange !== null)<x-delta :value="$salesChange" on-dark class="mr-2" /> @endif{{ $count }} invoice</x-stat>
        <x-stat icon="trending-up" label="Laba kotor" :value="rupiah($gross)" :href="route('reports.profit', ['periode' => 'kustom'] + $range)">Margin {{ persen($sales ? $gross / $sales * 100 : 0) }}</x-stat>
        <x-stat icon="hand-coins" label="Piutang" :value="rupiah($receivables->total)" :href="route('receivables.index')">@if ($receivables->overdueCount)<span class="text-danger">{{ rupiah_ringkas($receivables->overdue) }} lewat tempo</span>@else Tidak ada yang lewat tempo @endif</x-stat>
        <x-stat icon="boxes" label="Nilai persediaan" :value="rupiah($inventory)" :href="route('reports.stock')">Dari harga beli rata-rata</x-stat>
        <x-stat icon="wallet" label="Utang supplier" :value="rupiah($payables->total)" :href="route('payables.index')">@if ($payables->soonCount)<span class="text-danger">{{ rupiah_ringkas($payables->soon) }} jatuh tempo dalam 7 hari</span>@else Tidak ada yang segera jatuh tempo @endif</x-stat>
        <x-stat icon="percent" label="Komisi bulan ini" :value="rupiah($commission)" :href="route('commissions.index')">{{ $commissionWaiting ? $commissionWaiting.' karyawan menunggu persetujuan' : 'Semua sudah disetujui' }}</x-stat>
    </x-stats>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-chart-card title="Penjualan dan laba kotor 12 bulan" height="h-88" :labels="array_column($monthly, 'label')" :series="[
            ['label' => 'Penjualan', 'data' => array_column($monthly, 'sales'), 'color' => '#2F5DA8'],
            ['label' => 'Laba kotor', 'data' => array_column($monthly, 'gross'), 'kind' => 'line', 'color' => '#D97706'],
        ]" />
        <x-todo />
    </div>

    <div class="grid gap-4 xl:grid-cols-[420px_minmax(0,1fr)]">
        <x-section title="Penjualan per kategori">
            @if ($byCategory)<x-donut :items="$byCategory" :total="$sales" />@else<x-empty-state title="Belum ada penjualan pada periode ini" />@endif
        </x-section>
        <x-section title="Penjualan terbaru" flush><x-slot:actions><a class="link" href="{{ route('sales.index') }}">Lihat semua</a></x-slot:actions> @include('dashboard.recent', ['recent' => $recent->take(5)])</x-section>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-section title="Stok menipis" flush><x-slot:actions><a class="link" href="{{ route('stock.index', ['status' => 'menipis']) }}">Lihat semua ({{ $lowStock->count() }})</a></x-slot:actions> @include('dashboard.low-stock')</x-section>
        <x-section title="Pengiriman belum dikonfirmasi" flush><x-slot:actions><a class="link" href="{{ route('deliveries.index', ['status' => 'tertunda']) }}">Lihat semua ({{ $late->count() }})</a></x-slot:actions> @include('dashboard.late')</x-section>
    </div>

    <x-section title="Harga supplier yang berubah" description="30 hari terakhir. Margin dihitung dari harga jual sekarang terhadap harga beli baru." flush><x-slot:actions><a class="link" href="{{ route('prices.index', ['margin' => 'kurang']) }}">Tinjau harga jual</a></x-slot:actions>
        @if ($prices->isEmpty())<x-empty-state icon="circle-check" title="Harga supplier stabil" text="Belum ada perubahan harga beli dalam 30 hari." />@else
        <div class="overflow-x-auto"><table class="dt"><thead><tr><th>Varian</th><th class="max-lg:hidden">Supplier</th><th class="num max-md:hidden">Sebelumnya</th><th class="num max-sm:hidden">Harga baru</th><th class="num max-sm:hidden">Perubahan</th><th class="num">Margin<span class="max-sm:hidden"> / target</span></th></tr></thead><tbody>
            @foreach ($prices->take(6) as $p)@php $m = margin_persen($p->variant->selling_price, $p->cost_price); @endphp<tr><td><a href="{{ route('prices.show', $p->variant_id) }}" data-drawer class="inline-block hover:underline"><x-variant :variant="$p->variant" /></a><span class="sub ml-7.5 sm:hidden">Harga beli <x-delta :value="$p->change" good="down" /></span></td><td class="max-lg:hidden">{{ $p->supplier->name }}</td><td class="num text-ink-2 max-md:hidden">{{ rupiah($p->previous_price) }}</td><td class="num max-sm:hidden">{{ rupiah($p->cost_price) }}</td><td class="num max-sm:hidden"><x-delta :value="$p->change" good="down" /></td><td class="num"><span @class(['font-medium text-warning' => $m < $p->variant->target_margin_percent - 0.05])>{{ persen($m) }}</span> <span class="text-ink-2 max-sm:hidden">/ {{ persen($p->variant->target_margin_percent, 0) }}</span></td></tr>@endforeach
        </tbody></table></div>@endif
    </x-section>
</x-app-layout>
