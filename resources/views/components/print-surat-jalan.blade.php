{{-- Satu lembar surat jalan. mode: ringkas (4 lembar per A4) | penuh (1 lembar per A4) --}}
@props(['dn', 'copy', 'mode' => 'ringkas'])
@php $small = $mode === 'ringkas'; @endphp
<section @class(['flex flex-col bg-white text-ink', 'sj-ringkas text-[10px] leading-[1.3]' => $small, 'sj-penuh text-sm' => ! $small])>
    <header @class(['flex items-start justify-between gap-4 border-b border-ink', 'pb-1.5' => $small, 'pb-4' => ! $small])>
        <x-letterhead :branch="$dn->branch" :compact="$small" />
        <div class="ml-auto shrink-0 text-right whitespace-nowrap"><p @class(['font-semibold', 'text-sm leading-tight' => $small, 'text-xl' => ! $small])>Surat Jalan</p><p class="tabular-nums">{{ $dn->delivery_number }}</p></div>
        <p @class(['shrink-0 border border-ink text-center font-semibold', 'w-28 px-2 py-1 text-xs' => $small, 'w-40 px-3 py-2 text-base' => ! $small])>{{ $copy }}</p>
    </header>
    <dl @class(['grid grid-cols-[auto_1fr_auto_auto] gap-x-3', 'py-1.5' => $small, 'gap-y-1 py-4' => ! $small])><dt>Penerima</dt><dd class="font-medium">{{ $dn->recipient_name }}</dd><dt>Tanggal</dt><dd>{{ tanggal($dn->delivery_date) }}</dd><dt>Alamat</dt><dd>{{ $dn->address }}</dd><dt>Sopir</dt><dd>{{ $dn->driver_name }}</dd><dt>Invoice</dt><dd>{{ $dn->invoice->invoice_number }}</dd><dt>Kendaraan</dt><dd>{{ $dn->vehicle_number }}</dd></dl>
    <table class="w-full border-collapse">
        <thead><tr class="border-y border-ink text-left">@foreach (['No', 'Barang', 'Tebal', 'Ukuran', 'Jumlah'] as $h)<th @class(['font-semibold', 'py-0.5' => $small, 'py-2' => ! $small, 'text-right' => $loop->last])>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($dn->items as $n => $i)<tr class="border-b border-line">@foreach ([$n + 1, $i->variant->product->name, angka($i->variant->thickness).' mm', $i->variant->size, angka($i->qty).' '.$i->variant->unit] as $cell)<td @class(['py-0.5' => $small, 'py-2' => ! $small, 'text-right font-medium' => $loop->last])>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
    </table>
    <footer @class(['mt-auto grid grid-cols-4 gap-4 text-center', 'pt-1' => $small, 'pt-12' => ! $small])>@foreach (['Kepala Kantor', 'Kepala Gudang', 'Sopir', 'Penerima'] as $sign)<div>{{ $sign }}<div @class(['mx-auto border-t border-ink', 'mt-7 w-4/5' => $small, 'mt-20 w-full' => ! $small])></div></div>@endforeach</footer>
</section>
