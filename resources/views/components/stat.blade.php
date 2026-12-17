{{-- Kartu angka. `solid` untuk satu angka terpenting di halaman; `active` saat kartunya sedang menjadi filter. --}}
@props(['label', 'value', 'href' => null, 'tone' => null, 'icon' => null, 'solid' => false, 'active' => false])
<div {{ $attributes->class(['relative min-w-0 rounded-xl border p-3.5 transition-colors duration-150 md:p-5', 'border-primary bg-primary text-white' => $solid, 'bg-white' => ! $solid, 'border-line' => ! $solid && ! $active, 'border-primary ring-1 ring-primary' => $active, 'hover:border-[#b9c5d6]' => $href && ! $solid && ! $active, 'hover:bg-primary-hover' => $href && $solid]) }}>
    <dt class="flex items-start sm:min-h-7.5 justify-between gap-2">
        <span @class(['text-sm', 'text-white/85' => $solid, 'text-ink-2' => ! $solid])>{{ $label }}</span>
        @if ($icon)<span @class(['-mt-1 -mr-1 flex size-8.5 shrink-0 items-center justify-center rounded-md max-sm:hidden', 'bg-white/15' => $solid, 'bg-danger-soft text-danger' => ! $solid && $tone === 'danger', 'bg-primary-soft text-primary' => ! $solid && $tone !== 'danger'])><x-icon :name="$icon" class="size-4.5" /></span>@endif
    </dt>
    <dd class="@container mt-1">
        <span @class(['block truncate text-[clamp(0.875rem,11.6cqi,1.5rem)] leading-[1.35] font-semibold tracking-[-0.02em] tabular-nums', 'text-danger' => $tone === 'danger' && ! $solid])>@if ($href)<a class="after:absolute after:inset-0 after:rounded-xl" href="{{ $href }}">{{ $value }}</a>@else{{ $value }}@endif</span>
        @if ($slot->isNotEmpty())<span @class(['mt-1 block text-xs sm:text-sm', 'text-white/85' => $solid, 'text-ink-2' => ! $solid])>{{ $slot }}</span>@endif
    </dd>
</div>
