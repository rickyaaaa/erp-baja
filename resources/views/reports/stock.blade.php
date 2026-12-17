<x-app-layout title="Laporan stok">
    <x-page-header title="Laporan stok" description="Perkiraan ketahanan stok memakai rata-rata penjualan 90 hari terakhir."><x-slot:actions>@include('reports.actions')</x-slot:actions></x-page-header>
    @if ($value)<x-stats><x-stat solid icon="boxes" label="Nilai persediaan" :value="rupiah($byCategory->sum())" />@foreach ($byCategory as $name => $v)<x-stat :label="$name" :value="rupiah($v)" />@endforeach</x-stats>@endif
    <x-data-table :table="$table" search="Cari produk, SKU, atau ukuran">
        @foreach ($table->rows as $r)<tr><td data-m="title"><x-variant :variant="$r->variant" /></td><td data-m="value" class="num font-medium">{{ angka($r->qty) }} <span class="font-normal text-ink-2">{{ $r->variant->unit }}</span></td><td data-m="meta" class="num max-md:text-left">{{ angka($r->sold) }}<span class="text-ink-2 md:hidden"> terjual 90 hari</span></td><td data-m="badge" @class(['num', 'font-medium text-warning' => $r->days !== null && $r->days <= 14])>{{ $r->days === null ? '–' : $r->days.' hari' }}</td>@if ($value)<td class="num">{{ rupiah($r->value) }}</td>@endif</tr>@endforeach
    </x-data-table>
</x-app-layout>
