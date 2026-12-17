<x-panel :title="$inv->invoice_number" :description="$inv->customer->name">
    <x-slot:badge><x-badge :status="$inv->status" /></x-slot:badge>
    <div class="px-5 py-5"><x-facts :items="['Tanggal' => tanggal($inv->invoice_date), 'Jatuh tempo' => tanggal($inv->due_date), 'Salesperson' => $inv->salesperson?->name, 'Surat jalan' => $inv->delivery?->delivery_number]" /></div>
    <ul class="divide-y divide-line border-y border-line px-5 text-sm">@foreach ($inv->items as $i)<li class="flex items-start justify-between gap-4 py-3"><div><x-variant :variant="$i->variant" /><p class="mt-0.5 ml-7.5 text-ink-2">{{ angka($i->qty) }} {{ $i->variant->unit }} × {{ rupiah($i->unit_price) }}</p></div><span class="font-medium whitespace-nowrap tabular-nums">{{ rupiah($i->subtotal) }}</span></li>@endforeach</ul>
    <dl class="space-y-2 px-5 py-5 text-sm">@foreach (['Total' => $inv->total, 'Sudah dibayar' => $inv->paid_amount, 'Sisa' => in_array($inv->status, ['draft', 'batal']) ? 0 : $inv->total - $inv->paid_amount] as $l => $v)<div class="flex justify-between"><dt class="text-ink-2">{{ $l }}</dt><dd class="font-medium tabular-nums">{{ rupiah($v) }}</dd></div>@endforeach</dl>
    <x-slot:footer><x-button icon="printer" :href="route('sales.print', $inv->id)">Cetak</x-button><x-button variant="primary" :href="route('sales.show', $inv->id)">Buka invoice</x-button></x-slot:footer>
</x-panel>
