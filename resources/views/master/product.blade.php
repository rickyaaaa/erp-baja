@php $cost = auth()->user()->can('view-cost-price'); $margin = auth()->user()->can('view-margin'); @endphp
<x-app-layout :title="$p->name" :crumbs="['Produk & varian' => route('products.index')]">
    <x-page-header :title="$p->name" :description="$p->category->name.' · '.($p->brand ? $p->brand.' · ' : '').'satuan '.$p->base_unit"><x-slot:actions>@can('products.manage')<x-button icon="pencil" :href="route('products.edit', $p->id)">Ubah produk</x-button>@endcan</x-slot:actions></x-page-header>
    <div class="card p-5"><x-facts :cols="4" :items="['Stok minimum' => angka($p->min_stock).' '.$p->base_unit.(App\Modules\Core\Support\BranchContext::multi() ? ' per cabang' : ''), 'Jumlah varian' => collect($p->variants)->where('is_active', true)->count(), 'Status' => $p->is_active ? 'Aktif' : 'Nonaktif']" /></div>
    <x-section title="Varian" flush><div class="max-md:border-t max-md:border-line md:overflow-x-auto"><table class="dt dt-cards"><thead><tr><th>Varian</th><th>SKU</th><th class="max-lg:hidden">Barcode</th><th class="num">Stok</th>@if ($cost)<th class="num">Harga beli terakhir</th>@endif<th class="num">Harga jual</th>@if ($margin)<th class="num">Margin</th>@endif</tr></thead><tbody>
        @foreach ($p->variants as $v)
            @continue(! $v->is_active)
            @php $qty = $stock[$v->id] ?? 0; @endphp
            <tr><td data-m="title"><span class="flex items-center gap-2.5 font-medium"><x-thickness :mm="$v->thickness" />@if ($margin)<a data-drawer href="{{ route('prices.show', $v->id) }}" class="hover:underline">{{ App\Modules\Core\Data\Store::spec($v) }}</a>@else{{ App\Modules\Core\Data\Store::spec($v) }}@endif</span></td><td data-m="meta" class="whitespace-nowrap text-ink-2">{{ $v->sku }}</td><td class="text-ink-2 max-lg:hidden">{{ $v->barcode }}</td><td data-m="badge" class="num">{{ angka($qty) }} <span class="text-ink-2">{{ $v->unit }}</span></td>
                @if ($cost)<td class="num">{{ rupiah($v->last_cost_price) }}</td>@endif<td data-m="value" class="num font-medium">{{ rupiah($v->selling_price) }}</td>@if ($margin)@php $m = margin_persen($v->selling_price, $v->last_cost_price); @endphp<td @class(['num', 'font-medium text-warning' => $m < $v->target_margin_percent - 0.05])>{{ persen($m) }}</td>@endif</tr>
        @endforeach
    </tbody></table></div></x-section>
</x-app-layout>
