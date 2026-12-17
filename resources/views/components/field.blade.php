{{-- Pembungkus label + kontrol + teks bantu --}}
@props(['label', 'for' => null, 'hint' => null, 'optional' => false])
<div {{ $attributes->class('field min-w-0') }}>
    <label class="label" @if ($for) for="{{ $for }}" @endif>{{ $label }}@if ($optional)<span class="font-normal text-ink-3"> (opsional)</span>@endif</label>
    {{ $slot }}
    @if ($hint)<p class="mt-1.5 text-xs text-ink-3">{{ $hint }}</p>@endif
    @if ($for && $errors->has($for))<p class="field-error" id="{{ $for }}-error">{{ $errors->first($for) }}</p>@endif
</div>
