{{-- Ikon Lucide inline. <x-icon name="package" class="size-5" /> --}}
@props(['name'])
@php
    static $icons;
    $icons ??= require app_path('Modules/Core/Support/icons.php');
@endphp
<svg {{ $attributes->merge(['class' => 'size-4 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$name] !!}</svg>
