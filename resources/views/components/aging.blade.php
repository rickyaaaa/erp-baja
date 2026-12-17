{{-- Umur utang / piutang: bilah proporsional dan angka tiap kelompok --}}
@props(['aging', 'param' => null])
@php
    $labels = App\Modules\Reporting\Services\Metrics::AGING; $total = max(1, array_sum($aging));
    $tones = ['current' => '#2F5DA8', '1-30' => '#E0A458', '31-60' => '#D07A2D', '61-90' => '#C2502A', '90+' => '#B42318'];
@endphp
<div {{ $attributes }}>
    <div class="flex h-2 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">@foreach ($aging as $key => $value)@if ($value > 0)<span class="min-w-1" style="width: {{ $value / $total * 100 }}%; background: {{ $tones[$key] }}"></span>@endif @endforeach</div>
    <dl class="mt-4 grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($aging as $key => $value)<div><dt class="flex items-center gap-2 text-sm text-ink-2"><span class="size-2 rounded-[2px]" style="background: {{ $tones[$key] }}"></span>{{ $labels[$key] }}</dt><dd class="mt-0.5 font-semibold tabular-nums">@if ($param && $value > 0)<a class="underline-offset-4 hover:underline" href="{{ request()->fullUrlWithQuery([$param => $key, 'hal' => null]) }}">{{ rupiah($value) }}</a>@else{{ rupiah($value) }}@endif</dd></div>@endforeach
    </dl>
</div>
