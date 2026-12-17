@php $labels = App\Modules\Reporting\Services\Metrics::AGING; @endphp
<x-app-layout title="Laporan utang & piutang">
    <x-page-header title="Laporan utang & piutang" :description="'Posisi per '.tanggal(today(), 'j F Y').', dikelompokkan menurut umur.'"><x-slot:actions>@include('reports.actions')</x-slot:actions></x-page-header>
    @foreach ([['Piutang pelanggan', 'Pelanggan', $receivables, 'receivables.index', 'pelanggan'], ['Utang supplier', 'Supplier', $payables, 'payables.index', 'supplier']] as [$title, $party, $rows, $route, $param])
        <x-section :title="$title" flush><x-slot:actions><span class="text-base font-semibold text-ink tabular-nums">{{ rupiah($rows->sum('total')) }}</span></x-slot:actions>
            <div class="overflow-x-auto"><table class="dt dt-sticky"><thead><tr><th>{{ $party }}</th>@foreach ($labels as $l)<th class="num">{{ $l }}</th>@endforeach<th class="num">Total</th></tr></thead>
                <tbody>@foreach ($rows as $r)<tr><td class="min-w-48"><a class="link" href="{{ route($route, [$param => $r->id]) }}">{{ $r->name }}</a></td>@foreach ($r->aging as $key => $v)<td @class(['num', 'text-ink-3' => ! $v, 'text-danger' => $v && $key !== 'current'])>{{ $v ? rupiah($v, false) : '–' }}</td>@endforeach<td class="num font-medium">{{ rupiah($r->total, false) }}</td></tr>@endforeach</tbody>
                <tfoot><tr><td>Total</td>@foreach ($labels as $key => $l)<td class="num">{{ rupiah($rows->sum(fn ($r) => $r->aging[$key]), false) }}</td>@endforeach<td class="num">{{ rupiah($rows->sum('total'), false) }}</td></tr></tfoot></table></div>
        </x-section>
    @endforeach
</x-app-layout>
