@php $status = request('status'); @endphp
<x-app-layout title="Pengiriman">
    <x-page-header title="Pengiriman" description="Surat jalan dari invoice penjualan."><x-slot:actions>@can('deliveries.manage')<x-button variant="primary" icon="plus" :href="route('deliveries.create')">Surat jalan baru</x-button>@endcan</x-slot:actions></x-page-header>
    <x-stats aria-label="Ringkasan, pilih kartu untuk menyaring">
        <x-stat icon="file-text" label="Siap dikirim" :value="angka($drafts)" :href="route('deliveries.index', ['status' => 'draft'])" :active="$status === 'draft'">Cetak lalu tandai dikirim</x-stat>
        <x-stat icon="truck" label="Dalam perjalanan" :value="angka($onTheWay)" :href="route('deliveries.index', ['status' => 'dikirim'])" :active="$status === 'dikirim'">Menunggu konfirmasi terima</x-stat>
        <x-stat icon="clock-alert" label="Belum dikonfirmasi" :value="angka($late)" :href="route('deliveries.index', ['status' => 'tertunda'])" :active="$status === 'tertunda'" :tone="$late ? 'danger' : null">Dikirim sebelum hari ini</x-stat>
        <x-stat icon="circle-check" label="Diterima bulan ini" :value="angka($received)" :href="route('deliveries.index', ['status' => 'diterima', 'dari' => today()->startOfMonth()->format('Y-m-d')])" :active="$status === 'diterima'">Sudah ditandatangani</x-stat>
    </x-stats>
    <x-data-table :table="$table" search="Cari nomor, penerima, atau sopir" empty-title="Belum ada surat jalan" empty-text="Buat surat jalan dari invoice yang barangnya akan dikirim.">@include('delivery.rows')</x-data-table>
</x-app-layout>
