<x-app-layout title="Supplier">
    <x-page-header title="Supplier" description="Kontak, termin, dan utang berjalan."><x-slot:actions><x-button variant="primary" icon="plus" data-drawer :href="route('suppliers.form')">Supplier baru</x-button></x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nama, kontak, atau telepon">
        @foreach ($table->rows as $s)<tr><td data-m="title"><a class="link" data-drawer href="{{ route('suppliers.show', $s->id) }}">{{ $s->name }}</a></td><td data-m="meta">{{ $s->contact_person }}</td><td class="whitespace-nowrap max-lg:hidden">{{ $s->phone }}</td><td class="num max-lg:hidden">{{ $s->payment_term_days }} hari</td><td data-m="value" class="num">{{ $s->owed ? rupiah($s->owed) : '–' }}</td><td class="num"><x-icon-button icon="pencil" :label="'Ubah '.$s->name" data-drawer :href="route('suppliers.form', $s->id)" class="-my-1" /></td></tr>@endforeach
    </x-data-table>
</x-app-layout>
