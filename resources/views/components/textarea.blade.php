@props(['label', 'name', 'value' => null, 'hint' => null, 'optional' => false, 'id' => null, 'wrap' => ''])
@php $id ??= 'f-'.$name; @endphp
<x-field :label="$label" :for="$id" :hint="$hint" :optional="$optional" :class="$wrap">
    <textarea id="{{ $id }}" name="{{ $name }}" data-label="{{ $label }}" @required(! $optional) {{ $attributes->class('input') }}>{{ old($name, $value) }}</textarea>
</x-field>
