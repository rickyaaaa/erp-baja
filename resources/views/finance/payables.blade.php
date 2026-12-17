<x-app-layout title="Utang supplier">
    <x-page-header title="Utang supplier" description="Terbentuk otomatis saat barang diterima." />
    <section class="card p-5"><p class="text-sm text-ink-2">Total utang</p><p class="mb-4 flex flex-wrap items-baseline gap-x-3"><span class="text-3xl font-semibold tracking-[-0.02em] tabular-nums">{{ rupiah($open->total) }}</span>@if ($open->soonCount)<a class="text-sm font-medium text-danger hover:underline" href="{{ route('payables.index', ['umur' => 'segera']) }}">{{ rupiah($open->soon) }} jatuh tempo dalam 7 hari</a>@endif</p><x-aging :aging="$aging" /></section>
    <x-data-table :table="$table" search="Cari nomor, supplier, atau pembelian" empty-title="Tidak ada utang" empty-text="Semua pembelian sudah lunas.">
        @foreach ($table->rows as $p)
            @php $late = $p->status !== 'paid' ? (int) $p->due_date->diffInDays(today(), false) : -99; @endphp
            <tr>
                <td data-m="title" class="whitespace-nowrap"><a class="link" data-drawer href="{{ route('payables.show', $p->id) }}">{{ $p->payable_number }}</a><span class="sub">{{ $p->purchase->po_number }}</span></td><td data-m="meta"><span class="md:font-medium">{{ $p->supplier->name }}</span></td>
                <td data-m="extra" class="whitespace-nowrap"><span class="md:hidden">Tempo </span>{{ tanggal($p->due_date, 'j M Y') }}@if ($late > 0)<span class="sub text-danger!">Lewat {{ $late }} hari</span>@elseif ($late >= -7)<span class="sub text-warning!">{{ $late === 0 ? 'Hari ini' : -$late.' hari lagi' }}</span>@endif</td>
                <td class="num text-ink-2 max-lg:hidden">{{ rupiah($p->total_amount) }}</td><td data-m="value" class="num font-medium">{{ rupiah($p->balance) }}</td><td data-m="badge"><x-badge :status="$p->status" /></td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
