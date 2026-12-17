{{-- Input Rupiah dengan pemisah ribuan --}}
@props(['label', 'name', 'value' => null, 'hint' => null, 'optional' => false, 'id' => null, 'max' => null, 'wrap' => ''])
@php $id ??= 'f-'.$name; @endphp
<x-field :label="$label" :for="$id" :hint="$hint" :optional="$optional" :class="$wrap">
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-ink-3">Rp</span>
        <input id="{{ $id }}" name="{{ $name }}" inputmode="numeric" autocomplete="off" data-money data-label="{{ $label }}" @if ($max) data-max="{{ (int) $max }}" @endif value="{{ $value ? rupiah($value, false) : '' }}" @required(! $optional) {{ $attributes->class('input pl-9 text-right tabular-nums') }}>
    </div>
</x-field>
