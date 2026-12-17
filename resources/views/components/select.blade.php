@props(['label', 'name', 'options' => [], 'value' => null, 'hint' => null, 'optional' => false, 'placeholder' => null, 'id' => null, 'wrap' => ''])
@php $id ??= 'f-'.$name; @endphp
<x-field :label="$label" :for="$id" :hint="$hint" :optional="$optional" :class="$wrap">
    <select id="{{ $id }}" name="{{ $name }}" data-label="{{ $label }}" @required(! $optional) {{ $attributes->class('input') }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>@endforeach
    </select>
</x-field>
