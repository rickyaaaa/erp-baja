{{-- Deret kartu angka. `three` untuk enam kartu dalam dua baris. --}}
@props(['three' => false])
<dl {{ $attributes->class(['grid grid-cols-2 gap-3 md:gap-4', $three ? 'lg:grid-cols-3' : 'lg:grid-cols-[repeat(auto-fit,minmax(170px,1fr))]']) }}>{{ $slot }}</dl>
