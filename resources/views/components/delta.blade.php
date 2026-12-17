{{-- Perubahan terhadap pembanding; `good` menentukan arah yang baik, `onDark` untuk kartu berwarna --}}
@props(['value', 'good' => 'up', 'suffix' => '', 'onDark' => false])
@php
    $flat = abs($value) < 0.05;
    $tone = $onDark ? 'text-white' : ($flat ? 'text-ink-2' : (($value > 0) === ($good === 'up') ? 'text-success' : 'text-danger'));
@endphp
<span {{ $attributes->class("inline-flex items-center align-bottom gap-0.5 font-medium tabular-nums $tone") }}>@unless ($flat)<x-icon :name="$value > 0 ? 'arrow-up' : 'arrow-down'" class="size-3.5" />@endunless{{ persen(abs($value)) }}<span class="sr-only">{{ $value >= 0 ? ' naik' : ' turun' }}</span></span>{{ $suffix }}
