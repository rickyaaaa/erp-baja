{{-- Daftar label: nilai. :items="['Label' => 'Nilai']"; nilai false tidak ditampilkan --}}
@props(['items', 'cols' => 2])
<dl {{ $attributes->class(['grid gap-x-8 gap-y-4 text-sm', 'grid-cols-2' => $cols === 2, 'grid-cols-2 md:grid-cols-4' => $cols === 4]) }}>
    @foreach ($items as $label => $value)@continue($value === false)<div class="min-w-0"><dt class="text-ink-2">{{ $label }}</dt><dd class="mt-0.5 font-medium break-words">{{ $value ?: '–' }}</dd></div>@endforeach
</dl>
