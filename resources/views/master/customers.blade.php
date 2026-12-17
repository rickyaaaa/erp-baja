<x-app-layout title="Pelanggan">
    <x-page-header title="Pelanggan" :description="$money ? 'Kontak, termin, dan batas kredit.' : 'Kontak dan alamat pengiriman.'"><x-slot:actions>@if ($money)<x-button variant="primary" icon="plus" data-drawer :href="route('customers.form')">Pelanggan baru</x-button>@endif</x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nama, kode, atau telepon">
        @foreach ($table->rows as $c)
            <tr><td data-m="title"><a class="link" data-drawer href="{{ route('customers.show', $c->id) }}">{{ $c->name }}</a></td><td data-m="meta" class="whitespace-nowrap text-ink-2">{{ $c->code }}</td><td class="whitespace-nowrap max-lg:hidden">{{ $c->phone }}</td><td class="{{ $money ? 'max-2xl:hidden' : 'max-lg:hidden' }}">{{ $c->address }}</td>
                @if ($money)<td class="num max-xl:hidden">{{ $c->payment_term_days ? $c->payment_term_days.' hari' : 'Tunai' }}</td><td data-m="value" @class(['num', 'font-medium text-danger' => $c->credit_limit && $c->owed > $c->credit_limit])>{{ $c->owed ? rupiah($c->owed) : '–' }}</td><td class="num text-ink-2 max-lg:hidden">{{ $c->credit_limit ? rupiah($c->credit_limit) : '–' }}</td>@endif
                <td data-m="badge"><x-badge :status="$c->is_active ? 'aktif' : 'nonaktif'" /></td>@if ($money)<td class="num"><x-icon-button icon="pencil" :label="'Ubah '.$c->name" data-drawer :href="route('customers.form', $c->id)" class="-my-1" /></td>@endif</tr>
        @endforeach
    </x-data-table>
</x-app-layout>
