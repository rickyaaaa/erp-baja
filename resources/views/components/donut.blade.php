{{-- Porsi per kelompok. Angkanya selalu tertulis di samping, jadi warna bukan satu-satunya penanda. --}}
@props(['items', 'total', 'caption' => 'Total'])
@php $offset = 25; $gap = count($items) > 1 ? 0.7 : 0; @endphp
<div {{ $attributes->class('flex flex-wrap items-center gap-x-6 gap-y-4') }}>
    <div class="relative mx-auto size-40 shrink-0">
        <svg viewBox="0 0 42 42" class="size-full" aria-hidden="true">
            @foreach ($items as $i)
                @php $share = $total > 0 ? $i['value'] / $total * 100 : 0; @endphp
                @if ($share > $gap)<circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $i['color'] }}" stroke-width="6" stroke-dasharray="{{ round($share - $gap, 2) }} {{ round(100 - $share + $gap, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}"><title>{{ $i['label'] }}: {{ rupiah($i['value']) }}</title></circle>@endif
                @php $offset -= $share; @endphp
            @endforeach
        </svg>
        <p class="absolute inset-0 flex flex-col items-center justify-center text-center"><span class="text-xs text-ink-2">{{ $caption }}</span><span class="font-semibold tabular-nums">{{ rupiah_ringkas($total) }}</span></p>
    </div>
    <ul class="min-w-44 flex-1 space-y-2.5 text-sm">
        @foreach ($items as $i)<li class="flex items-baseline gap-2.5"><span class="size-2.5 shrink-0 rounded-[3px]" style="background: {{ $i['color'] }}"></span><span class="min-w-0 flex-1">{{ $i['label'] }}</span><span class="text-ink-2 tabular-nums">{{ rupiah_ringkas($i['value']) }}</span><span class="w-11 text-right font-medium tabular-nums">{{ persen($total > 0 ? $i['value'] / $total * 100 : 0, 0) }}</span></li>@endforeach
    </ul>
</div>
