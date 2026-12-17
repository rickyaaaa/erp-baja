<x-app-layout title="Stok">
    <x-page-header title="Stok" :description="$allBranches ? 'Jumlah tersedia per varian dan cabang.' : 'Jumlah tersedia per varian.'"><x-slot:actions>@can('stock.transfer')<x-button icon="arrow-left-right" :href="route('transfers.create')">Transfer</x-button>@endcan @can('stock.adjust')<x-button variant="primary" icon="clipboard-check" :href="route('stock.opname')">Stok opname</x-button>@endcan</x-slot:actions></x-page-header>
    <x-stats aria-label="Ringkasan, pilih kartu untuk menyaring">
        @if ($value)<x-stat solid icon="boxes" label="Nilai persediaan" :value="rupiah($worth)" :href="route('reports.stock')">Dari harga beli rata-rata</x-stat>@endif
        <x-stat icon="package" label="Perlu diisi ulang" :value="(($counts['menipis'] ?? 0) + ($counts['habis'] ?? 0)).' varian'" :href="route('stock.index', ['status' => 'menipis'])" :active="request('status') === 'menipis'" :tone="($counts['habis'] ?? 0) ? 'danger' : null">{{ $counts['habis'] ?? 0 }} di antaranya habis</x-stat>
        <x-stat icon="circle-check" label="Stok aman" :value="($counts['aman'] ?? 0).' varian'" :href="route('stock.index', ['status' => 'aman'])" :active="request('status') === 'aman'">Di atas stok minimum</x-stat>
        @if ($moving !== null)<x-stat icon="arrow-left-right" label="Transfer berjalan" :value="$moving.' transfer'" :href="route('transfers.index')">Draft dan dalam perjalanan</x-stat>@endif
    </x-stats>
    <x-data-table :table="$table" search="Cari produk, SKU, tebal, atau ukuran">
        @if ($value)<x-slot:summary>Nilai persediaan hasil filter <span class="font-medium text-ink tabular-nums">{{ rupiah($table->all->sum(fn ($s) => $s->qty_on_hand * $s->variant->average_cost_price)) }}</span>, dihitung dari harga beli rata-rata.</x-slot:summary> @endif
        @foreach ($table->rows as $s)
            <tr>
                <td data-m="title">@can('stock.card')<a data-drawer href="{{ route('stock.card', [$s->branch_id, $s->variant_id]) }}" class="inline-block hover:underline"><x-variant :variant="$s->variant" sku /></a>@else<x-variant :variant="$s->variant" sku />@endcan</td>
                @if ($allBranches)<td data-m="meta">{{ $s->branch->name }}</td>@endif
                <td data-m="value" @class(['num font-medium', 'text-warning' => $s->status === 'menipis', 'text-danger' => $s->status === 'habis'])>{{ angka($s->qty_on_hand) }}<span class="font-normal text-ink-2"> {{ $s->variant->unit }}</span></td><td class="num text-ink-2 max-lg:hidden">{{ angka($s->min_stock) }}</td>
                @if ($value)<td class="num max-lg:hidden">{{ rupiah($s->qty_on_hand * $s->variant->average_cost_price) }}</td>@endif
                <td class="num max-xl:hidden">{{ rupiah($s->variant->selling_price) }}</td>
                <td data-m="badge"><x-badge :status="'stok.'.$s->status" /></td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
