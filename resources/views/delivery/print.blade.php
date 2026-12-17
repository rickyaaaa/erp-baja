<x-print-layout :title="'Surat jalan '.$dn->delivery_number" :back="route('deliveries.show', $dn->id)" :track="route('deliveries.printed', $dn->id)">
    <x-slot:tools>
        <div class="flex rounded-md border border-line p-0.5" role="group" aria-label="Tata letak cetak">@foreach (['ringkas' => '4 lembar per halaman', 'penuh' => '1 lembar per halaman'] as $key => $text)<a href="{{ route('deliveries.print', [$dn->id, 'tata' => $key]) }}" @class(['rounded-sm px-2.5 py-1.5 text-sm', 'bg-primary-soft font-medium text-primary' => $mode === $key, 'text-ink-2 hover:text-ink' => $mode !== $key]) @if ($mode === $key) aria-current="true" @endif>{{ $text }}</a>@endforeach</div>
    </x-slot:tools>
    @if ($mode === 'ringkas')
        <div class="sj-sheet">@foreach ($copies as $copy)<x-print-surat-jalan :dn="$dn" :copy="$copy" />@endforeach</div>
    @else
        <div class="space-y-6 print:space-y-0">@foreach ($copies as $copy)<x-print-surat-jalan :dn="$dn" :copy="$copy" mode="penuh" />@endforeach</div>
    @endif
</x-print-layout>
