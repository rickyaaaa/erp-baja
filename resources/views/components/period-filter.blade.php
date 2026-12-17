{{-- Filter periode untuk dashboard & laporan --}}
@props(['period', 'exclude' => []])
<form method="get" x-data="{ key: @js($period->key) }" {{ $attributes->class('no-print flex flex-wrap items-center gap-2') }}>
    @foreach (request()->only('per_') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <select name="periode" class="input w-auto" aria-label="Periode" x-model="key" @change="if (key !== 'kustom') $nextTick(() => $root.submit())">@foreach (array_diff_key(App\Modules\Core\Support\Period::OPTIONS, array_flip($exclude)) as $k => $text)<option value="{{ $k }}" @selected($period->key === $k)>{{ $text }}</option>@endforeach</select>
    <template x-if="key === 'kustom'"><div class="flex flex-wrap items-center gap-2"><x-date-range :from="$period->from->format('Y-m-d')" :to="$period->to->format('Y-m-d')" /><button class="btn btn-secondary">Terapkan</button></div></template>
</form>
