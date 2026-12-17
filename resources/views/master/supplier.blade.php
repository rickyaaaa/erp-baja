<x-panel :title="$s->name" :description="$s->address">
    <div class="px-5 py-5"><x-facts :items="['Kontak' => $s->contact_person, 'Telepon' => $s->phone, 'Termin' => $s->payment_term_days.' hari', 'Status' => $s->is_active ? 'Aktif' : 'Nonaktif']" /></div>
    <h3 class="border-t border-line px-5 pt-5 pb-2 text-base">Perubahan harga terbaru</h3>
    <ul class="px-5 text-sm">@foreach ($prices as $p)<li class="flex items-center justify-between gap-4 border-b border-line py-2"><x-variant :variant="$p->variant" /><span class="text-right whitespace-nowrap tabular-nums">{{ rupiah($p->cost_price) }}<span class="block text-xs text-ink-2">{{ tanggal($p->effective_date) }}</span></span></li>@endforeach</ul>
    <h3 class="px-5 pt-6 pb-2 text-base">Pembelian terakhir</h3>
    <ul class="px-5 pb-5 text-sm">@foreach ($purchases as $po)<li class="flex items-center justify-between gap-4 border-b border-line py-2"><span><a class="link" href="{{ route('purchases.show', $po->id) }}">{{ $po->po_number }}</a> <span class="text-ink-2">{{ tanggal($po->order_date) }}</span></span><span class="tabular-nums">{{ rupiah($po->total) }}</span></li>@endforeach</ul>
    <x-slot:footer><x-button variant="primary" data-drawer :href="route('suppliers.form', $s->id)">Ubah supplier</x-button></x-slot:footer>
</x-panel>
