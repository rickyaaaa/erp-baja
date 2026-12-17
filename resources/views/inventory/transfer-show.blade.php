<x-panel :title="$t->transfer_number" :description="$t->from->name.' ke '.$t->to->name">
    <x-slot:badge><x-badge :status="$t->status" /></x-slot:badge>
    <div class="px-5 py-5"><x-facts :items="['Tanggal' => tanggal($t->transfer_date), 'Dibuat oleh' => $t->creator->name]" /></div>
    <ul class="divide-y divide-line border-y border-line px-5 text-sm">@foreach ($t->items as $i)<li class="flex items-center justify-between gap-4 py-3"><x-variant :variant="$i->variant" /><span class="font-medium whitespace-nowrap tabular-nums">{{ angka($i->qty) }} {{ $i->variant->unit }}</span></li>@endforeach</ul>
    <x-slot:footer>
        @php $may = App\Modules\Inventory\Http\InventoryController::mayAdvance($t); @endphp
        @if ($t->status === 'draft')<x-confirm-button :action="route('transfers.delete', $t->id)" variant="ghost" danger title="Hapus draft transfer?" :text="$t->transfer_number.' belum memengaruhi stok.'" ok="Hapus draft">Hapus draft</x-confirm-button>@endif
        @if ($t->status === 'draft' && $may)<x-confirm-button :action="route('transfers.send', $t->id)" variant="primary" title="Kirim transfer ini?" :text="'Stok '.$t->from->name.' berkurang sesuai jumlah barang.'" ok="Kirim">Setujui dan kirim</x-confirm-button>
        @elseif ($t->status === 'dikirim' && $may)<x-confirm-button :action="route('transfers.receive', $t->id)" variant="primary" title="Barang sudah diterima?" :text="'Stok '.$t->to->name.' bertambah sesuai jumlah barang.'" ok="Konfirmasi terima">Konfirmasi terima</x-confirm-button>
        @else @if ($t->status !== 'diterima')<p class="mr-auto self-center text-sm text-ink-2">Menunggu {{ $t->status === 'draft' ? $t->from->name.' mengirim' : $t->to->name.' mengonfirmasi' }}.</p>@endif<x-button data-close>Tutup</x-button>@endif
    </x-slot:footer>
</x-panel>
