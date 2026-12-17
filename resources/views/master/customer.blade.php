<x-panel :title="$c->name" :description="$c->code">
    <x-slot:badge><x-badge :status="$c->is_active ? 'aktif' : 'nonaktif'" /></x-slot:badge>
    <div class="px-5 py-5"><x-facts :items="['Telepon' => $c->phone, 'Alamat' => $c->address] + ($money ? ['Termin' => $c->payment_term_days ? $c->payment_term_days.' hari' : 'Tunai', 'Batas kredit' => $c->credit_limit ? rupiah($c->credit_limit) : 'Tidak ada'] : [])" /></div>
    @if (auth()->user()->role !== 'kepala_gudang')
        <h3 class="border-t border-line px-5 pt-5 pb-2 text-base">Invoice terakhir</h3>
        <ul class="px-5 pb-5 text-sm">@forelse ($invoices as $i)<li class="flex items-center justify-between gap-4 border-b border-line py-2"><span><a class="link" href="{{ route('sales.show', $i->id) }}">{{ $i->invoice_number }}</a> <span class="text-ink-2">{{ tanggal($i->invoice_date) }}</span></span><span class="flex items-center gap-3"><span class="tabular-nums">{{ rupiah($i->total) }}</span><x-badge :status="$i->status" /></span></li>@empty<li class="text-ink-2">Belum ada invoice.</li>@endforelse</ul>
    @endif
    @if ($money)<x-slot:footer><x-button data-drawer :href="route('customers.form', $c->id)">Ubah pelanggan</x-button><x-button variant="primary" :href="route('sales.create', ['pelanggan' => $c->id])">Penjualan baru</x-button></x-slot:footer> @endif
</x-panel>
