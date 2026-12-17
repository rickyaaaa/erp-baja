@props(['title', 'text' => null, 'icon' => 'inbox'])
<div {{ $attributes->class('flex flex-col items-center px-4 py-12 text-center') }}>
    <x-icon :name="$icon" class="size-7 text-muted" />
    <p class="mt-3 font-medium">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-[46ch] text-sm text-ink-2">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>
