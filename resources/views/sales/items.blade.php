@php $margin = auth()->user()->can('view-margin'); @endphp
<div class="max-md:border-t max-md:border-line md:overflow-x-auto"><table class="dt dt-cards"><thead><tr><th>Produk</th><th class="num">Jumlah</th><th class="num">Harga</th>@if ($margin)<th class="num">Margin</th>@endif<th class="num">Subtotal</th></tr></thead><tbody>
    @foreach ($inv->items as $i)
        <tr><td data-m="title"><x-variant :variant="$i->variant" /></td><td data-m="meta" class="num max-md:text-left">{{ angka($i->qty) }} {{ $i->variant->unit }}</td><td class="num">{{ rupiah($i->unit_price) }}@if ($i->discount)<span class="sub">Diskon {{ rupiah($i->discount) }}</span>@endif</td>
            @if ($margin)@php $m = margin_persen($i->subtotal, $i->qty * $i->cost_price_snapshot); @endphp<td data-m="badge" class="num"><span @class(['font-medium text-warning' => $m < $i->variant->target_margin_percent - 0.05])>{{ persen($m) }}</span><span class="sub max-md:hidden">HPP {{ rupiah($i->cost_price_snapshot) }}</span></td>@endif
            <td data-m="value" class="num font-medium">{{ rupiah($i->subtotal) }}</td></tr>
    @endforeach
</tbody></table></div>
