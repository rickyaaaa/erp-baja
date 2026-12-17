@php $manage = auth()->user()->can('receivables.manage'); @endphp
<x-app-layout title="Piutang">
    <x-page-header title="Piutang" :description="$manage ? 'Invoice yang belum lunas, diurutkan dari jatuh tempo terlama.' : 'Invoice Anda yang belum lunas.'" />
    <section class="card p-5"><p class="text-sm text-ink-2">Total piutang</p><p class="mb-4 flex flex-wrap items-baseline gap-x-3"><span class="text-3xl font-semibold tracking-[-0.02em] tabular-nums">{{ rupiah($open->total) }}</span>@if ($open->overdueCount)<a class="text-sm font-medium text-danger hover:underline" href="{{ route('receivables.index', ['umur' => 'telat']) }}">{{ rupiah($open->overdue) }} lewat jatuh tempo</a>@endif</p><x-aging :aging="$aging" param="umur" /></section>
    <x-data-table :table="$table" search="Cari invoice atau pelanggan" empty-title="Tidak ada piutang" empty-text="Semua invoice sudah lunas.">
        @foreach ($table->rows as $i)
            @php $late = (int) $i->due_date->diffInDays(today(), false); @endphp
            <tr>
                <td data-m="title" class="whitespace-nowrap"><a class="link" href="{{ route('sales.show', $i->id) }}">{{ $i->invoice_number }}</a><span class="sub">{{ tanggal($i->invoice_date, 'j M Y') }}</span></td><td data-m="meta"><span class="md:font-medium">{{ $i->customer->name }}</span><span class="sub max-md:hidden">{{ $i->customer->phone }}</span></td>
                <td data-m="extra" class="whitespace-nowrap"><span class="md:hidden">Tempo </span>{{ tanggal($i->due_date, 'j M Y') }}@if ($late > 0)<span class="sub text-danger!">Lewat {{ $late }} hari</span>@elseif ($late === 0)<span class="sub text-warning!">Hari ini</span>@else<span class="sub">{{ -$late }} hari lagi</span>@endif</td>
                <td class="num text-ink-2 max-lg:hidden">{{ rupiah($i->total) }}</td><td data-m="value" class="num font-medium">{{ rupiah($i->balance) }}</td>
                <td data-m="badge"><x-badge :status="$i->status" /></td>
                <td data-m="action" class="num">@if ($manage)<x-button size="sm" :data-open="'bayar-'.$i->id">Catat bayar</x-button><x-payment-modal :id="'bayar-'.$i->id" :action="route('sales.pay', $i->id)" :party="$i->customer->name" :number="$i->invoice_number" :balance="$i->balance" />@endif</td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
