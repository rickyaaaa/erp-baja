<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :description="$period->label()"><x-slot:actions><x-period-filter :period="$period" /></x-slot:actions></x-page-header>
    <x-stats>
        <x-stat solid icon="receipt-text" label="Penjualan" :value="rupiah($sales)" :href="route('sales.index', $period->query())">@if ($salesChange !== null)<x-delta :value="$salesChange" on-dark class="mr-2" /> @endif{{ $count }} invoice</x-stat>
        <x-stat icon="hand-coins" label="Piutang berjalan" :value="rupiah($receivables->total)" :href="route('receivables.index')">{{ $receivables->rows->count() }} invoice belum lunas</x-stat>
        <x-stat icon="clock-alert" label="Lewat jatuh tempo" :value="rupiah($receivables->overdue)" :href="route('receivables.index', ['umur' => 'telat'])" :tone="$receivables->overdueCount ? 'danger' : null">{{ $receivables->overdueCount }} invoice perlu ditagih</x-stat>
        <x-stat icon="truck" label="Surat jalan draft" :value="angka($undelivered)" :href="route('deliveries.index', ['status' => 'draft'])">Siap dicetak dan dikirim</x-stat>
    </x-stats>
    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-section title="Penjualan terbaru" flush><x-slot:actions><a class="link" href="{{ route('sales.index') }}">Lihat semua</a></x-slot:actions> @include('dashboard.recent')</x-section>
        <x-todo />
    </div>
    <x-section title="Pengiriman belum dikonfirmasi" flush><x-slot:actions><a class="link" href="{{ route('deliveries.index', ['status' => 'tertunda']) }}">Lihat semua ({{ $late->count() }})</a></x-slot:actions> @include('dashboard.late')</x-section>
</x-app-layout>
