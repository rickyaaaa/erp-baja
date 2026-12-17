@php
    $active = in_array($po->status, ['dikirim', 'diterima_sebagian']); $received = $po->status === 'diterima'; $payable = $po->payable; $left = $payable ? $payable->total_amount - $payable->paid_amount : 0;
    $steps = [
        ['label' => 'Draft', 'done' => true, 'note' => tanggal($po->created_at, 'j M')],
        ['label' => 'Dipesan', 'done' => ! in_array($po->status, ['draft', 'dibatalkan']), 'note' => $po->status === 'draft' ? 'Belum dikirim' : tanggal($po->order_date, 'j M')],
        ['label' => 'Diterima', 'done' => $received, 'note' => $received ? tanggal($po->received_date, 'j M') : ($po->status === 'diterima_sebagian' ? 'Sebagian' : 'Menunggu barang')],
        ...($price ? [['label' => 'Dibayar', 'done' => $received && $payable?->status === 'paid', 'note' => $payable ? ($payable->status === 'paid' ? 'Lunas' : 'Tempo '.tanggal($payable->due_date, 'j M')) : '']] : []),
    ];
@endphp
<x-app-layout :title="$po->po_number" :crumbs="['Pembelian' => route('purchases.index')]">
    <x-page-header :title="$po->po_number" :description="$po->supplier->name.' · '.tanggal($po->order_date, 'j F Y')">
        <x-slot:badge><x-badge :status="$po->status" /></x-slot:badge>
        <x-slot:actions>
            @can('purchases.manage')
                @if (in_array($po->status, ['draft', 'dikirim']))<x-confirm-button :action="route('purchases.cancel', $po->id)" variant="ghost" danger icon="ban" title="Batalkan pembelian ini?" :text="$po->po_number.' ditandai dibatalkan dan barangnya tidak bisa diterima lagi.'" ok="Batalkan pembelian">Batalkan</x-confirm-button>@endif
                @if ($po->status === 'draft')
                    <x-button icon="pencil" :href="route('purchases.edit', $po->id)">Ubah</x-button>
                    <x-confirm-button :action="route('purchases.order', $po->id)" variant="primary" icon="send" title="Tandai sudah dipesan?" :text="'Pesanan ke '.$po->supplier->name.' menunggu barang datang.'" ok="Tandai dipesan">Tandai dipesan</x-confirm-button>
                @endif
            @endcan
            @if ($active)<x-button variant="primary" icon="package-check" :href="route('purchases.receive', $po->id)">Terima barang</x-button>@endif
        </x-slot:actions>
    </x-page-header>
    @if ($po->status !== 'dibatalkan')<section class="card px-3 py-5 md:px-5"><x-steps :steps="$steps" label="Progres pembelian" /></section>@endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-section title="Barang" flush>
            <div class="max-md:border-t max-md:border-line md:overflow-x-auto"><table class="dt dt-cards">
                <thead><tr><th>Produk</th><th class="num">Dipesan</th><th class="num">Diterima</th>@if ($price)<th class="num">Harga beli</th><th class="num">Subtotal</th>@endif</tr></thead>
                <tbody>
                    @foreach ($po->items as $i)
                        <tr>
                            <td data-m="title"><x-variant :variant="$i->variant" /></td>
                            <td data-m="meta" class="num max-md:text-left">{{ angka($i->qty) }} {{ $i->variant->unit }}</td>
                            <td data-m="badge" @class(['num', 'font-medium text-warning' => $i->received_qty < $i->qty && $po->status !== 'draft'])>{{ angka($i->received_qty) }}<span class="md:hidden"> diterima</span></td>
                            @if ($price)<td class="num">{{ rupiah($i->cost_price) }}</td><td data-m="value" class="num font-medium">{{ rupiah($i->subtotal) }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </x-section>
        <div class="page">
            @if ($price)
                <x-section title="Utang supplier">
                    @if ($payable)
                        <p class="flex items-center justify-between gap-3 text-sm"><span class="text-ink-2">{{ $payable->payable_number }}</span><x-badge :status="$payable->status" /></p>
                        <p class="mt-1 text-3xl font-semibold tracking-[-0.02em] tabular-nums">{{ rupiah($left) }}</p>
                        <p class="mt-0.5 text-sm text-ink-2">Sisa dari {{ rupiah($payable->total_amount) }}, jatuh tempo {{ tanggal($payable->due_date, 'j F Y') }}</p>
                        <x-button class="mt-4 w-full" data-drawer :href="route('payables.show', $payable->id)">{{ $left > 0 ? 'Catat pembayaran' : 'Lihat pembayaran' }}</x-button>
                    @else<p class="text-sm text-ink-2">Terbentuk otomatis sebesar barang yang diterima.</p>@endif
                    <dl class="mt-4 space-y-2 border-t border-line pt-3.5 text-sm"><div class="flex justify-between"><dt class="text-ink-2">Subtotal</dt><dd class="tabular-nums">{{ rupiah($po->subtotal) }}</dd></div>@if ($po->discount)<div class="flex justify-between"><dt class="text-ink-2">Diskon</dt><dd class="tabular-nums">−{{ rupiah($po->discount) }}</dd></div>@endif<div class="flex justify-between font-semibold"><dt>Total pesanan</dt><dd class="tabular-nums">{{ rupiah($po->total) }}</dd></div></dl>
                </x-section>
            @endif
            <x-section title="Supplier"><x-facts :items="['Nama' => $po->supplier->name, 'Kontak' => $po->supplier->contact_person, 'Telepon' => $po->supplier->phone, 'Dikirim ke' => App\Modules\Core\Support\BranchContext::multi() ? $po->branch->name : false]" />@if ($po->note)<p class="mt-4 border-t border-line pt-3.5 text-sm"><span class="text-ink-2">Catatan</span><br>{{ $po->note }}</p>@endif</x-section>
        </div>
    </div>
</x-app-layout>
