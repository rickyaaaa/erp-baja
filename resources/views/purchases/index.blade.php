@php $status = request('status'); $from = today()->startOfMonth()->format('Y-m-d'); @endphp
<x-app-layout title="Pembelian">
    <x-page-header title="Pembelian" description="Pesanan ke supplier dan penerimaan barang."><x-slot:actions>@can('purchases.manage')<x-button variant="primary" icon="plus" :href="route('purchases.create')">Pembelian baru</x-button>@endcan</x-slot:actions></x-page-header>
    <x-stats aria-label="Ringkasan, pilih kartu untuk menyaring">
        <x-stat icon="package-check" label="Menunggu barang" :value="$waiting->count().' pesanan'" :href="route('purchases.index', ['status' => 'menunggu'])" :active="$status === 'menunggu'">@if ($price){{ rupiah($waiting->sum('total')) }}@else Catat saat barang tiba @endif</x-stat>
        <x-stat icon="shopping-cart" label="Pesanan bulan ini" :value="$price ? rupiah($month->sum('total')) : $month->count().' pesanan'" :href="route('purchases.index', ['dari' => $from])" :active="request('dari') === $from">{{ $price ? $month->count().' pesanan' : 'Sejak '.tanggal($from, 'j M') }}</x-stat>
        <x-stat icon="file-text" label="Draft" :value="$drafts.' draft'" :href="route('purchases.index', ['status' => 'draft'])" :active="$status === 'draft'">Belum dikirim ke supplier</x-stat>
        @if ($payables)<x-stat icon="wallet" label="Utang supplier" :value="rupiah($payables->total)" :href="route('payables.index')">{{ $payables->soonCount }} jatuh tempo dalam 7 hari</x-stat>@endif
    </x-stats>
    <x-data-table :table="$table" search="Cari nomor atau supplier" empty-title="Belum ada pembelian">
        @foreach ($table->rows as $po)
            <tr>
                <td data-m="title" class="whitespace-nowrap"><a class="link" href="{{ route('purchases.show', $po->id) }}">{{ $po->po_number }}</a></td>
                <td data-m="extra" class="whitespace-nowrap">{{ tanggal($po->order_date, 'j M Y') }}</td><td data-m="meta" class="min-w-40"><span class="md:font-medium">{{ $po->supplier->name }}</span></td>
                <td class="whitespace-nowrap text-ink-2 max-2xl:hidden">{{ tanggal($po->received_date, 'j M Y') }}</td><td class="max-w-64 truncate text-ink-2 max-2xl:hidden">{{ collect($po->items)->map(fn ($i) => $i->variant->product->name.' '.angka($i->variant->thickness).' mm')->implode(', ') }}</td>
                @if ($price)<td data-m="value" class="num font-medium">{{ rupiah($po->total) }}</td>@endif
                <td data-m="badge"><x-badge :status="$po->status" /></td>
                <td data-m="action" class="num">@if (in_array($po->status, ['dikirim', 'diterima_sebagian']))<x-button size="sm" :href="route('purchases.receive', $po->id)">Terima</x-button>@endif</td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
