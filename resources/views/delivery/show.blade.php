@php
    $steps = [
        ['label' => 'Siap kirim', 'done' => true, 'note' => tanggal($dn->created_at, 'j M')],
        ['label' => 'Dikirim', 'done' => $dn->status !== 'draft', 'note' => $dn->status === 'draft' ? 'Rencana '.tanggal($dn->delivery_date, 'j M') : tanggal($dn->delivery_date, 'j M')],
        ['label' => 'Diterima', 'done' => $dn->status === 'diterima', 'note' => $dn->status === 'diterima' ? 'Sudah ditandatangani' : ''],
    ];
@endphp
<x-app-layout :title="$dn->delivery_number" :crumbs="['Pengiriman' => route('deliveries.index')]">
    <x-page-header :title="$dn->delivery_number" :description="$dn->recipient_name.' · '.tanggal($dn->delivery_date, 'j F Y')">
        <x-slot:badge><x-badge :status="$dn->status" /></x-slot:badge>
        <x-slot:actions>
            <x-button icon="printer" :href="route('deliveries.print', $dn->id)">Cetak 4 rangkap</x-button>
            @can('deliveries.manage')
                @if ($dn->status === 'draft')<x-confirm-button :action="route('deliveries.send', $dn->id)" variant="primary" icon="truck" title="Tandai sudah dikirim?" :text="'Barang berangkat dengan '.$dn->driver_name.', '.$dn->vehicle_number.'.'" ok="Tandai dikirim">Tandai dikirim</x-confirm-button>
                @elseif ($dn->status === 'dikirim')<x-confirm-button :action="route('deliveries.received', $dn->id)" variant="primary" icon="circle-check" title="Barang sudah diterima?" text="Pastikan lembar surat jalan sudah ditandatangani penerima." ok="Tandai diterima">Tandai diterima</x-confirm-button>@endif
            @endcan
        </x-slot:actions>
    </x-page-header>
    <section class="card px-3 py-5 md:px-5"><x-steps :steps="$steps" label="Progres pengiriman" /></section>
    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-section title="Barang" flush><div class="max-md:border-t max-md:border-line"><table class="dt dt-cards"><thead><tr><th>Barang</th><th>SKU</th><th class="num">Jumlah</th></tr></thead><tbody>@foreach ($dn->items as $i)<tr><td data-m="title"><x-variant :variant="$i->variant" /></td><td data-m="meta" class="text-ink-2">{{ $i->variant->sku }}</td><td data-m="value" class="num font-medium">{{ angka($i->qty) }} {{ $i->variant->unit }}</td></tr>@endforeach</tbody></table></div></x-section>
        <x-section title="Pengiriman">
            <x-facts :items="['Penerima' => $dn->recipient_name, 'Sopir' => $dn->driver_name, 'Kendaraan' => $dn->vehicle_number, 'Cabang asal' => App\Modules\Core\Support\BranchContext::multi() ? $dn->branch->name : false, 'Sudah dicetak' => $dn->printed_count.' kali']" />
            <p class="mt-4 text-sm"><span class="text-ink-2">Alamat</span><br><span class="font-medium">{{ $dn->address }}</span></p>
            @if ($dn->note)<p class="mt-4 text-sm"><span class="text-ink-2">Catatan</span><br>{{ $dn->note }}</p>@endif
            <p class="mt-4 border-t border-line pt-3.5 text-sm"><span class="text-ink-2">Dari invoice</span> <a class="link ml-1" href="{{ route('sales.show', $dn->invoice->id) }}">{{ $dn->invoice->invoice_number }}</a></p>
        </x-section>
    </div>
</x-app-layout>
