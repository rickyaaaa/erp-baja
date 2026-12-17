{{-- Buka dengan <button data-open="id">. size: md (512px) | lg (640px) | xl (900px) --}}
@props(['id', 'title', 'size' => 'md', 'description' => null])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class(['modal', 'max-w-[640px]' => $size === 'lg', 'max-w-[900px]' => $size === 'xl']) }}>
    <div class="flex items-start justify-between gap-4 px-5 pt-5">
        <div><h2 id="{{ $id }}-title" class="text-lg">{{ $title }}</h2>@if ($description)<p class="mt-1 text-sm text-ink-2">{{ $description }}</p>@endif</div>
        <x-icon-button icon="x" label="Tutup" data-close class="-mt-1 -mr-1.5" />
    </div>
    {{ $slot }}
</dialog>
