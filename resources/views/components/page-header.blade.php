@props(['title', 'description' => null])
<header {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-6 gap-y-3 py-1') }}>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1"><h1 class="text-2xl tracking-[-0.02em]">{{ $title }}</h1>{{ $badge ?? '' }}</div>
        @if ($description)<p class="mt-0.5 max-w-[75ch] text-ink-2">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="no-print flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</header>
