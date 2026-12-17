{{--
    Grafik Chart.js satu sumbu Rupiah, dengan legenda dan tabel angka.
    :series="[['label' => 'Penjualan', 'data' => [...], 'kind' => 'bar', 'color' => '#2F5DA8']]"
--}}
@props(['labels', 'series', 'title', 'height' => 'h-72', 'horizontal' => false, 'axis' => 'Periode'])
<figure x-data="chart({ labels: @js($labels), series: @js($series), horizontal: @js($horizontal) })" {{ $attributes->class('card p-5') }}>
    <figcaption class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 class="text-lg">{{ $title }}</h2>
        @if (count($series) > 1)<span class="flex flex-wrap gap-x-4 text-sm text-ink-2">@foreach ($series as $s)<span class="inline-flex items-center gap-1.5"><span @class(['w-3 rounded-[2px]', 'h-0.5' => ($s['kind'] ?? 'bar') === 'line', 'h-3' => ($s['kind'] ?? 'bar') === 'bar']) style="background: {{ $s['color'] }}"></span>{{ $s['label'] }}</span>@endforeach</span>@endif
    </figcaption>
    <div class="relative mt-4 {{ $height }}"><canvas x-ref="canvas" role="img" aria-label="Grafik {{ $title }}. Angka lengkap tersedia di bawah grafik."></canvas></div>
    <details class="no-print mt-3 text-sm">
        <summary class="link inline-block list-none [&::-webkit-details-marker]:hidden">Lihat angka</summary>
        <div class="mt-2 overflow-x-auto"><table class="dt"><thead><tr><th scope="col">{{ $axis }}</th>@foreach ($series as $s)<th scope="col" class="num">{{ $s['label'] }}</th>@endforeach</tr></thead><tbody>@foreach ($labels as $i => $label)<tr><td class="whitespace-nowrap">{{ $label }}</td>@foreach ($series as $s)<td class="num">{{ rupiah($s['data'][$i]) }}</td>@endforeach</tr>@endforeach</tbody></table></div>
    </details>
</figure>
