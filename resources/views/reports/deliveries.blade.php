<x-app-layout title="Laporan pengiriman">
    <x-page-header title="Laporan pengiriman" description="Semua surat jalan beserta status penerimaannya."><x-slot:actions>@include('reports.actions')</x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nomor, penerima, atau sopir">@include('delivery.rows')</x-data-table>
</x-app-layout>
