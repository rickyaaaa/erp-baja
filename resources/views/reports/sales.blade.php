<x-app-layout title="Laporan penjualan">
    <x-page-header title="Laporan penjualan" :description="$period->label().' · '.rupiah($total).' dari '.$count.' invoice'"><x-slot:actions><x-period-filter :period="$period" />@include('reports.actions')</x-slot:actions></x-page-header>
    <x-tabs label="Kelompokkan laporan" :items="collect($groups)->map(fn ($text, $key) => ['label' => $text, 'url' => request()->fullUrlWithQuery(['per_' => $key, 'hal' => null, 'q' => null, 'urut' => null, 'arah' => null]), 'active' => $key === $by])->values()->all()" />
    <x-data-table :table="$table" search="Cari di laporan ini" empty-title="Tidak ada penjualan pada periode ini" empty-text="Pilih periode lain untuk melihat data.">
        @foreach ($table->rows as $r)
            <tr><td data-m="title">@if ($r->variant)<x-variant :variant="$r->variant" />@else<span class="font-medium">{{ $r->label }}</span>@endif</td><td data-m="meta" class="num max-md:text-left">{{ angka($r->qty) }} <span class="text-ink-2">{{ $r->variant?->unit }}</span><span class="text-ink-2 md:hidden">{{ $r->variant ? '' : 'invoice' }}</span></td><td data-m="value" class="num font-medium">{{ rupiah($r->total) }}</td>
                <td data-m="badge" class="num"><span class="inline-flex items-center justify-end gap-2.5"><span class="h-1.5 w-16 overflow-hidden rounded-full bg-primary-soft max-lg:hidden" aria-hidden="true"><span class="block h-full rounded-full bg-[#2F5DA8]" style="width: {{ min(100, $r->share) }}%"></span></span><span class="w-12">{{ persen($r->share) }}</span></span></td>
                @if ($profit)<td class="num">{{ rupiah($r->gross) }}</td><td class="num text-ink-2 max-lg:hidden">{{ persen($r->total ? $r->gross / $r->total * 100 : 0) }}</td>@endif</tr>
        @endforeach
    </x-data-table>
</x-app-layout>
