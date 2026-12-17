{{--
    Tabel data standar dalam satu kartu: pencarian, filter, rentang tanggal, sorting, pagination
    (server-side, tercermin di URL). Kolom ditentukan di App\Modules\Core\Support\Table; isi baris
    ditulis pada slot. Di layar kecil, <td data-m="title|value|meta|badge|extra|action"> disusun
    menjadi kartu.
--}}
@props(['table', 'id' => 'utama', 'title' => null, 'search' => 'Cari…', 'emptyTitle' => 'Belum ada data', 'emptyText' => null, 'export' => true])
@php $active = collect($table->filters)->pluck('value')->filter()->count() + (request('dari') || request('sampai') ? 1 : 0); @endphp
<div x-data="dataTable" class="card card-flush flex flex-col">
    @if ($title)<h2 class="px-5 pt-4.5 text-lg">{{ $title }}</h2>@endif
    <form x-ref="filters" method="get" role="search" class="no-print flex flex-wrap items-center gap-2 p-4 md:px-5"
        @submit.prevent="apply()" @change="apply()" @input.debounce.300ms="if ($event.target.type === 'search') apply()">
        @if ($table->searchable)
            <div class="relative min-w-0 flex-1 md:max-w-80">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3" />
                <input type="search" name="q" value="{{ request('q') }}" class="input pl-9.5" placeholder="{{ $search }}" aria-label="{{ $search }}" @change.stop>
            </div>
        @endif
        @if ($table->filters || $table->hasDates)
            <button type="button" class="btn btn-secondary md:hidden" @click="more = !more" :aria-expanded="more"><x-icon name="sliders-horizontal" />Filter{{ $active ? " ($active)" : '' }}</button>
            <div class="w-full md:flex md:w-auto" :class="more || 'max-md:hidden'">
                <div class="grid grid-cols-2 gap-2 md:flex md:flex-wrap">
                    @foreach ($table->filters as $param => $f)
                        <select name="{{ $param }}" class="input md:w-auto md:max-w-52" aria-label="{{ $f['label'] }}"><option value="">{{ $f['label'] }}: semua</option>@foreach ($f['options'] as $value => $text)<option value="{{ $value }}" @selected($f['value'] === (string) $value)>{{ $text }}</option>@endforeach</select>
                    @endforeach
                    @if ($table->hasDates)<x-date-range />@endif
                </div>
            </div>
        @endif
        <button type="button" class="btn btn-ghost" x-show="filtered" x-cloak @click="reset()"><x-icon name="x" />Hapus filter</button>
        <noscript><button class="btn btn-secondary">Terapkan</button></noscript>
    </form>

    <div x-ref="body" data-dt-body="{{ $id }}" :aria-busy="loading" class="transition-opacity duration-150" :class="loading && 'opacity-50'">
        @if (isset($summary) && $table->isFiltered())<div class="px-5 pb-3.5 text-sm text-ink-2">{{ $summary }}</div>@endif
        @if ($table->total === 0)
            @if ($table->isFiltered())
                <x-empty-state class="border-t border-line" icon="search" title="Tidak ada hasil yang cocok" text="Ubah kata kunci atau longgarkan filter."><button type="button" class="btn btn-secondary" @click="reset()">Hapus filter</button></x-empty-state>
            @else
                <x-empty-state class="border-t border-line" :title="$emptyTitle" :text="$emptyText">{{ $empty ?? '' }}</x-empty-state>
            @endif
        @else
            <div class="max-md:border-t max-md:border-line md:overflow-x-auto">
                <table class="dt dt-cards">
                    <thead><tr>
                        @foreach ($table->columns as $col)
                            @continue($col['csv'] ?? false)
                            @php $sorted = ($col['sort'] ?? false) && $table->sort === $col[1]; @endphp
                            <th scope="col" class="{{ $col['class'] ?? '' }}" @if ($sorted) aria-sort="{{ $table->direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                @if ($col['sort'] ?? false)<a data-dt href="{{ $table->sortUrl($col[1]) }}" class="inline-flex items-center gap-1 rounded-sm hover:text-ink hover:underline">{{ $col[0] }}<x-icon :name="$sorted ? ($table->direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevrons-up-down'" class="size-3 {{ $sorted ? 'text-primary' : 'opacity-45' }}" /></a>
                                @elseif ($col[0] === '')<span class="sr-only">Aksi</span>@else{{ $col[0] }}@endif
                            </th>
                        @endforeach
                    </tr></thead>
                    <tbody>{{ $slot }}</tbody>
                    @isset($foot)<tfoot>{{ $foot }}</tfoot>@endisset
                </table>
            </div>
            <x-pagination :table="$table" :export="$export" />
        @endif
    </div>
</div>
