{{-- Rentang tanggal; parameter URL: dari & sampai --}}
@props(['from' => null, 'to' => null])
<div {{ $attributes->class('col-span-2 flex items-center gap-1.5') }} role="group" aria-label="Rentang tanggal">
    <input type="date" name="dari" value="{{ $from ?? request('dari') }}" class="input md:w-36" aria-label="Dari tanggal"><span class="text-ink-3">–</span><input type="date" name="sampai" value="{{ $to ?? request('sampai') }}" class="input md:w-36" aria-label="Sampai tanggal">
</div>
