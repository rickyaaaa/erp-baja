@props(['variant' => 'info', 'title' => null])
@php
    [$tone, $icon] = [
        'info' => ['bg-info-soft text-info', 'info'], 'warning' => ['bg-warning-soft text-warning', 'triangle-alert'],
        'danger' => ['bg-danger-soft text-danger', 'circle-alert'], 'success' => ['bg-success-soft text-success', 'circle-check'],
    ][$variant];
@endphp
<div {{ $attributes->class("flex gap-2.5 rounded-md px-3 py-2.5 text-sm $tone") }} role="{{ $variant === 'danger' ? 'alert' : 'note' }}">
    <x-icon :name="$icon" class="mt-0.5 size-4" />
    <div class="min-w-0 text-ink">@if ($title)<p class="font-medium">{{ $title }}</p>@endif<div>{{ $slot }}</div></div>
</div>
