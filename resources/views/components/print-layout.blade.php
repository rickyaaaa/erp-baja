{{-- Pratinjau cetak A4. Toolbar tidak ikut tercetak. `track` adalah alamat pencatat jumlah cetak. --}}
@props(['title', 'back', 'track' => ''])
<x-base-layout :title="$title">
    <div class="no-print sticky top-0 z-10 flex flex-wrap items-center gap-2 border-b border-line bg-white px-4 py-2.5 md:px-6">
        <x-button variant="ghost" icon="arrow-left" :href="$back" class="-ml-3">Kembali</x-button><p class="mr-auto font-medium">{{ $title }}</p>{{ $tools ?? '' }}<x-button variant="primary" icon="printer" :data-print="$track">Cetak atau simpan PDF</x-button>
    </div>
    <div class="overflow-x-auto py-6 print:p-0">{{ $slot }}</div>
    <x-toast />
</x-base-layout>
