@php
    $line = fn ($now, $was) => $was != 0 ? ($now - $was) / abs($was) * 100 : null;
    $pct = fn ($v) => $pl->revenue ? persen($v / $pl->revenue * 100) : '–';
@endphp
<x-app-layout title="Laba rugi">
    <x-page-header title="Laba rugi" :description="$period->label().' · '.App\Modules\Core\Support\BranchContext::label()"><x-slot:actions><x-period-filter :period="$period" />@include('reports.actions')</x-slot:actions></x-page-header>
    <x-stats>
        <x-stat solid icon="trending-up" label="Laba bersih" :value="rupiah($pl->net)">{{ $pct($pl->net) }} dari penjualan</x-stat>
        <x-stat icon="receipt-text" label="Penjualan" :value="rupiah($pl->revenue)" :href="route('sales.index', $period->query())">{{ $pl->count }} invoice</x-stat>
        <x-stat icon="percent" label="Laba kotor" :value="rupiah($pl->gross)">{{ $pct($pl->gross) }} dari penjualan</x-stat>
        <x-stat icon="banknote" label="Beban" :value="rupiah($pl->expense)" :href="route('expenses.index', $period->query())">{{ $pct($pl->expense) }} dari penjualan</x-stat>
    </x-stats>
    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,540px)_minmax(0,1fr)]">
        <div class="card p-5">
            <table class="w-full border-collapse text-sm [&_td]:py-2 [&_th]:py-2">
                <thead><tr class="text-xs text-ink-2"><th class="text-left font-medium">Pos</th><th class="text-right font-medium">Jumlah</th><th class="pl-5 text-right font-medium max-sm:hidden">Dari penjualan</th><th class="pl-5 text-right font-medium max-sm:hidden">Perubahan</th></tr></thead>
                <tbody class="tabular-nums">
                    @foreach ([
                        ['Pendapatan penjualan', $pl->revenue, $before->revenue, 'row', 'up'], ['Harga pokok penjualan (HPP)', -$pl->cogs, -$before->cogs, 'row', null],
                        ['Laba kotor', $pl->gross, $before->gross, 'sum', 'up'],
                        ...$pl->expenses->map(fn ($v, $k) => [$k, -$v, -($before->expenses[$k] ?? 0), 'sub', null])->values()->all(),
                        ['Total beban', -$pl->expense, -$before->expense, 'row', null], ['Laba bersih', $pl->net, $before->net, 'total', 'up'],
                    ] as [$label, $now, $was, $kind, $good])
                        @php $change = $line(abs($now), abs($was)); @endphp
                        <tr @class(['border-t border-line' => $kind !== 'total', 'border-t border-ink text-base font-semibold' => $kind === 'total', 'font-semibold' => $kind === 'sum', 'text-ink-2' => $kind === 'sub'])>
                            <td @class(['pl-4' => $kind === 'sub'])>{{ $label }}</td><td @class(['text-right whitespace-nowrap', 'text-danger' => $kind === 'total' && $now < 0])>{{ rupiah($now) }}</td><td class="pl-5 text-right font-normal text-ink-2 max-sm:hidden">{{ $pct(abs($now)) }}</td>
                            <td class="pl-5 text-right text-sm font-normal max-sm:hidden">@if ($kind === 'total' || $kind === 'sum' ? $was == 0 : $change === null)–@elseif ($good)<x-delta :value="$line($now, $was)" />@else<span class="text-ink-2">{{ persen($change, 1, true) }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="mt-4 text-sm text-ink-2">{{ $pl->count }} invoice. Dibandingkan {{ $period->previous()->label() }}. HPP memakai harga modal yang dikunci saat transaksi.</p>
        </div>
            <x-chart-card title="Laba kotor, beban, dan laba bersih per bulan" :labels="array_column($monthly, 'label')" height="h-80" :series="[
                ['label' => 'Laba kotor', 'data' => array_column($monthly, 'gross'), 'color' => '#2F5DA8'], ['label' => 'Beban', 'data' => array_column($monthly, 'expense'), 'color' => '#A9B8D0'],
                ['label' => 'Laba bersih', 'data' => array_column($monthly, 'net'), 'kind' => 'line', 'color' => '#D97706'],
            ]" />
    </div>
</x-app-layout>
