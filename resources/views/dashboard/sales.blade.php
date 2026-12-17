<x-app-layout title="Dashboard">
    <x-page-header :title="'Halo, '.strtok(auth()->user()->name, ' ')" :description="$period->label()"><x-slot:actions><x-period-filter :period="$period" /></x-slot:actions></x-page-header>
    <x-stats>
        <x-stat solid icon="receipt-text" label="Penjualan saya" :value="rupiah($sales)" :href="route('sales.index', $period->query())">@if ($salesChange !== null)<x-delta :value="$salesChange" on-dark class="mr-2" /> @endif{{ $count }} invoice</x-stat>
        <x-stat icon="percent" label="Komisi bulan ini" :value="rupiah($commission)" :href="route('commissions.index')">Menunggu persetujuan</x-stat>
        <x-stat icon="banknote" label="Komisi siap dibayar" :value="rupiah($approved)" :href="route('commissions.index', ['status' => 'approved'])">Sudah disetujui</x-stat>
        <x-stat icon="hand-coins" label="Belum dibayar" :value="rupiah($open->total)" :href="route('receivables.index')">{{ $open->rows->count() }} invoice, {{ $open->overdueCount }} lewat tempo</x-stat>
    </x-stats>
    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-section title="Penjualan terbaru saya" flush><x-slot:actions><a class="link" href="{{ route('sales.index') }}">Lihat semua</a></x-slot:actions> @include('dashboard.recent')</x-section>
        <x-todo />
    </div>
</x-app-layout>
