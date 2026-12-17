<x-app-layout title="Transfer antar cabang" :crumbs="['Stok' => route('stock.index')]">
    <x-page-header title="Transfer antar cabang" description="Cabang asal mengirim, cabang tujuan mengonfirmasi terima."><x-slot:actions><x-button variant="primary" icon="plus" :href="route('transfers.create')">Transfer baru</x-button></x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nomor atau cabang" empty-title="Belum ada transfer">
        @foreach ($table->rows as $t)
            <tr><td data-m="title" class="whitespace-nowrap"><a class="link" data-drawer href="{{ route('transfers.show', $t->id) }}">{{ $t->transfer_number }}</a></td><td data-m="value" class="whitespace-nowrap">{{ tanggal($t->transfer_date, 'j M Y') }}</td><td class="whitespace-nowrap">{{ $t->from->name }}</td><td data-m="meta" class="md:whitespace-nowrap"><span class="md:hidden">{{ $t->from->name }} ke </span>{{ $t->to->name }}</td><td class="max-w-80 truncate text-ink-2 max-lg:hidden">{{ collect($t->items)->map(fn ($i) => $i->variant->product->name.' '.angka($i->variant->thickness).' mm × '.angka($i->qty))->implode(', ') }}</td><td data-m="badge"><x-badge :status="$t->status" /></td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
