<x-app-layout title="Produk & varian">
    <x-page-header title="Produk & varian" description="Satu produk bisa punya banyak ketebalan dan ukuran."><x-slot:actions>@can('products.manage')<x-button variant="primary" icon="plus" :href="route('products.create')">Produk baru</x-button>@endcan</x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari produk, merek, atau SKU">
        @foreach ($table->rows as $p)
            @php $live = collect($p->variants)->where('is_active', true); $prices = $live->pluck('selling_price'); $t = $live->pluck('thickness')->unique()->sort(); @endphp
            <tr><td data-m="title"><a class="link" href="{{ route('products.show', $p->id) }}">{{ $p->name }}</a></td><td data-m="meta">{{ $p->category->name }}</td><td class="max-lg:hidden">{{ $p->brand }}</td>
                <td data-m="extra" class="whitespace-nowrap">{{ $live->count() }} varian <span class="text-ink-2">{{ angka($t->min()) }}–{{ angka($t->max()) }} mm</span></td><td class="num max-lg:hidden">{{ rupiah($prices->min()) }} – {{ rupiah($prices->max(), false) }}</td><td data-m="value" class="num">{{ angka($p->stock) }} <span class="text-ink-2">{{ $p->base_unit }}</span></td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
