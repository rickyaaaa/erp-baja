@props(['table', 'export' => true])
@php
    $first = ($table->page - 1) * $table->perPage + 1;
    $last = min($table->total, $table->page * $table->perPage);
@endphp
<div class="no-print flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-3 text-sm text-ink-2 max-md:border-t max-md:border-line">
    <p class="tabular-nums">Menampilkan {{ angka($first) }}–{{ angka($last) }} dari {{ angka($table->total) }} data</p>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        @if ($export)<a class="link" href="{{ $table->url(['ekspor' => 'csv']) }}" download>Unduh CSV</a>@endif
        @if ($table->total > 25)
            <span class="flex items-center gap-1" role="group" aria-label="Baris per halaman">@foreach ([25, 50, 100] as $n)<a data-dt href="{{ $table->url(['per' => $n, 'hal' => null]) }}" @class(['rounded-sm px-1.5 py-1 tabular-nums hover:bg-soft', 'bg-soft font-medium text-ink' => $table->perPage === $n]) @if ($table->perPage === $n) aria-current="true" @endif>{{ $n }}</a>@endforeach<span>per halaman</span></span>
            <nav class="flex items-center gap-1" aria-label="Halaman">
                @if ($table->page > 1)<a data-dt class="btn btn-secondary btn-sm btn-icon" href="{{ $table->url(['hal' => $table->page - 1]) }}" aria-label="Halaman sebelumnya"><x-icon name="chevron-left" /></a>@else<span class="btn btn-secondary btn-sm btn-icon" aria-disabled="true"><x-icon name="chevron-left" /></span>@endif
                <span class="px-2 tabular-nums">{{ $table->page }} / {{ $table->lastPage }}</span>
                @if ($table->page < $table->lastPage)<a data-dt class="btn btn-secondary btn-sm btn-icon" href="{{ $table->url(['hal' => $table->page + 1]) }}" aria-label="Halaman berikutnya"><x-icon name="chevron-right" /></a>@else<span class="btn btn-secondary btn-sm btn-icon" aria-disabled="true"><x-icon name="chevron-right" /></span>@endif
            </nav>
        @endif
    </div>
</div>
