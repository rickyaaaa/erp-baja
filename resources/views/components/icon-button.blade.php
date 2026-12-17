{{-- Tombol ikon; label wajib untuk pembaca layar dan tooltip. --}}
@props(['icon', 'label', 'href' => null, 'size' => 'sm', 'variant' => 'ghost'])
@php $class = "btn btn-$variant btn-icon btn-$size"; @endphp
@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class($class) }}><x-icon :name="$icon" /></a>
@else
    <button type="button" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class($class) }}><x-icon :name="$icon" /></button>
@endif
