@props(['label', 'name', 'checked' => false, 'hint' => null])
<label {{ $attributes->class('flex items-start gap-3') }}>
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) class="mt-0.5 size-4 shrink-0">
    <span><span class="block text-sm font-medium">{{ $label }}</span>@if ($hint)<span class="mt-0.5 block text-xs text-ink-3">{{ $hint }}</span>@endif</span>
</label>
