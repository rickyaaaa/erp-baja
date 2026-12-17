{{-- Kartu berjudul. `flush` untuk isi yang menempel ke tepi kartu (tabel, daftar). --}}
@props(['title' => null, 'description' => null, 'flush' => false])
<section {{ $attributes->class(['card', 'card-flush' => $flush]) }}>
    @if ($title)
        <div class="card-head">
            <div class="min-w-0"><h2 class="text-lg">{{ $title }}</h2>@if ($description)<p class="text-sm text-ink-2">{{ $description }}</p>@endif</div>
            @isset($actions)<div class="no-print flex items-center gap-2 text-sm">{{ $actions }}</div>@endisset
        </div>
    @endif
    @if ($flush){{ $slot }}@else<div @class(['px-5 pb-5', 'pt-5' => ! $title])>{{ $slot }}</div>@endif
</section>
