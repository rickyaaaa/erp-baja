@php $balance = $p->total_amount - $p->paid_amount; @endphp
<x-panel :title="$p->payable_number" :description="$p->supplier->name">
    <x-slot:badge><x-badge :status="$p->status" /></x-slot:badge>
    <div class="px-5 py-5"><x-facts :items="['Pembelian' => $p->purchase->po_number, 'Jatuh tempo' => tanggal($p->due_date), 'Total utang' => rupiah($p->total_amount), 'Sisa' => rupiah($balance)]" /></div>
    <h3 class="border-t border-line px-5 pt-5 text-base">Riwayat pembayaran</h3>
    @forelse ($p->payments as $pay)<div class="flex items-baseline justify-between gap-4 px-5 py-2.5 text-sm"><span>{{ tanggal($pay->payment_date) }} <span class="text-ink-2">{{ collect([$pay->method === 'cash' ? 'Tunai' : 'Transfer', $pay->reference_number])->filter()->implode(' · ') }}</span></span><span class="font-medium tabular-nums">{{ rupiah($pay->amount) }}</span></div>@empty<p class="px-5 py-2 text-sm text-ink-2">Belum ada pembayaran.</p>@endforelse
    @if ($balance > 0)
        <h3 class="mt-4 border-t border-line px-5 pt-5 text-base">Catat pembayaran</h3>
<x-form id="bayar-utang" :action="route('payables.pay', $p->id)" class="grid gap-4 px-5 py-4 sm:grid-cols-2"><x-payment-fields id="utang" :balance="$balance" /></x-form>
    @endif
    <x-slot:footer><x-button :href="route('purchases.show', $p->purchase->id)">Buka pembelian</x-button>@if ($balance > 0)<x-button type="submit" form="bayar-utang" variant="primary">Catat pembayaran</x-button>@endif</x-slot:footer>
</x-panel>
