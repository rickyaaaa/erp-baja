{{-- Catat pembayaran piutang --}}
@props(['id', 'action', 'party', 'balance', 'number'])
<x-modal :id="$id" title="Catat pembayaran" :description="$number.' · '.$party">
    <x-modal-form :action="$action" submit="Catat pembayaran">
        <div class="flex items-baseline justify-between rounded-md bg-soft px-3.5 py-3 sm:col-span-2"><span class="text-ink-2">Sisa tagihan</span><span class="text-lg font-semibold tabular-nums">{{ rupiah($balance) }}</span></div>
        <x-payment-fields :id="$id" :balance="$balance" />
        <x-input label="Catatan" name="note" :id="$id.'-note'" optional wrap="sm:col-span-2" />
    </x-modal-form>
</x-modal>
