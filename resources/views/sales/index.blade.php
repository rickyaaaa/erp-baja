@php $status = request('status'); $isMonth = request('dari') === $range['dari'] && request('sampai') === $range['sampai'] && ! $status; @endphp
<x-app-layout title="Penjualan">
    <x-page-header title="Penjualan" :description="auth()->user()->role === 'sales' ? 'Invoice yang Anda buat.' : 'Semua invoice, dari draft sampai lunas.'"><x-slot:actions>@can('sales.create')<x-button variant="primary" icon="plus" :href="route('sales.create')">Penjualan baru</x-button>@endcan</x-slot:actions></x-page-header>
    <x-stats aria-label="Ringkasan, pilih kartu untuk menyaring">
        <x-stat icon="receipt-text" label="Penjualan bulan ini" :value="rupiah($month->sum('total'))" :href="route('sales.index', $range)" :active="$isMonth">{{ $month->count() }} invoice</x-stat>
        <x-stat icon="hand-coins" label="Belum lunas" :value="rupiah($open->total)" :href="route('sales.index', ['status' => 'terbuka'])" :active="$status === 'terbuka'">{{ $open->rows->count() }} invoice</x-stat>
        <x-stat icon="clock-alert" label="Lewat jatuh tempo" :value="rupiah($open->overdue)" :tone="$open->overdueCount ? 'danger' : null" :href="route('sales.index', ['status' => 'telat'])" :active="$status === 'telat'">{{ $open->overdueCount }} invoice</x-stat>
        <x-stat icon="file-text" label="Draft" :value="rupiah($drafts->sum('total'))" :href="route('sales.index', ['status' => 'draft'])" :active="$status === 'draft'">{{ $drafts->count() }} belum diterbitkan</x-stat>
    </x-stats>
    <x-data-table :table="$table" search="Cari nomor, pelanggan, atau sales" empty-title="Belum ada penjualan" empty-text="Invoice yang tersimpan akan muncul di sini.">
        @foreach ($table->rows as $inv)
            @php $isOpen = App\Modules\Reporting\Services\Metrics::isOpen($inv); $late = $isOpen && $inv->due_date < today(); @endphp
            <tr>
                <td data-m="title" class="whitespace-nowrap"><a class="link" href="{{ route('sales.show', $inv->id) }}">{{ $inv->invoice_number }}</a><span class="sub">{{ tanggal($inv->invoice_date, 'j M Y') }}</span></td>
                <td data-m="meta"><span class="md:font-medium">{{ $inv->customer->name }}</span><span class="sub max-md:hidden">{{ $inv->salesperson?->name }}</span></td>
                <td class="whitespace-nowrap max-lg:hidden">{{ tanggal($inv->due_date, 'j M Y') }}@if ($late)<span class="sub text-danger!">Lewat {{ (int) $inv->due_date->diffInDays(today()) }} hari</span>@endif</td>
                <td data-m="value" class="num font-medium">{{ rupiah($inv->total) }}@if ($inv->status === 'sebagian_dibayar')<span class="sub">Sisa {{ rupiah($inv->total - $inv->paid_amount) }}</span>@endif</td>
                <td data-m="badge"><x-badge :status="$inv->status" /></td>
                <td class="num"><x-row-menu :id="'inv-'.$inv->id" :label="'Aksi '.$inv->invoice_number">
                    <a class="menu-item" data-drawer href="{{ route('sales.panel', $inv->id) }}"><x-icon name="eye" />Lihat ringkas</a>
                    @if ($inv->status === 'draft')@can('sales.create')<a class="menu-item" href="{{ route('sales.edit', $inv->id) }}"><x-icon name="pencil" />Lanjutkan draft</a>@endcan @endif
                    <a class="menu-item" href="{{ route('sales.print', $inv->id) }}"><x-icon name="printer" />Cetak invoice</a>
                    @can('deliveries.manage')@if ($inv->delivery)<a class="menu-item" href="{{ route('deliveries.show', $inv->delivery->id) }}"><x-icon name="truck" />Buka surat jalan</a>@elseif (! in_array($inv->status, ['draft', 'batal']))<a class="menu-item" href="{{ route('deliveries.create', ['invoice' => $inv->id]) }}"><x-icon name="truck" />Buat surat jalan</a>@endif @endcan
                </x-row-menu></td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
