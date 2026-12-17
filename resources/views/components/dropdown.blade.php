{{-- Menu berbasis popover. side: end (bawah, rata kanan) | start | right --}}
@props(['id', 'side' => 'end'])
<div popover id="{{ $id }}" data-side="{{ $side }}" {{ $attributes->class('menu') }}>{{ $slot }}</div>
