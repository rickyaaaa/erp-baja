@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'optional' => false, 'id' => null, 'suffix' => null, 'wrap' => ''])
@php $id ??= 'f-'.$name; @endphp
<x-field :label="$label" :for="$id" :hint="$hint" :optional="$optional" :class="$wrap">
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" data-label="{{ $label }}" @required(! $optional) {{ $attributes->class(['input', 'pr-14' => $suffix]) }}>
        @if ($suffix)<span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-3">{{ $suffix }}</span>@endif
    </div>
</x-field>
