<x-app-layout title="Harga & margin">
    <x-page-header title="Harga & margin" :description="$below ? $below.' dari '.$total.' varian punya margin di bawah target. Pilih varian untuk menghitung harga baru.' : 'Semua varian memenuhi target margin.'" />
    <x-data-table :table="$table" search="Cari produk, SKU, atau ukuran">
        @foreach ($table->rows as $v)
            @php $low = $v->gap < -0.05; @endphp
            <tr><td data-m="title"><a data-drawer href="{{ route('prices.show', $v->id) }}" class="inline-block hover:underline"><x-variant :variant="$v" /></a></td><td data-m="meta" class="num max-md:text-left"><span class="md:hidden">Modal </span>{{ rupiah($v->last_cost_price) }}</td><td class="num text-ink-2 max-2xl:hidden">{{ rupiah($v->average_cost_price) }}</td><td class="num max-lg:hidden">@if ($v->change !== null)<x-delta :value="$v->change" good="down" />@else<span class="text-ink-3">–</span>@endif</td><td data-m="value" class="num font-medium">{{ rupiah($v->selling_price) }}</td>
                <td data-m="badge" @class(['num', 'font-medium text-warning' => $low])>{{ persen($v->margin) }}</td><td class="num text-ink-2">{{ persen($v->target_margin_percent, 0) }}</td><td class="num"><x-button size="sm" data-drawer :href="route('prices.show', $v->id)">Atur harga</x-button></td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
