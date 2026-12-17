<x-panel :title="$stock->variant->product->name" :description="App\Modules\Core\Data\Store::spec($stock->variant).' · '.$stock->variant->sku.(App\Modules\Core\Support\BranchContext::multi() ? ' · '.$stock->branch->name : '')">
    <x-slot:badge><x-badge :status="'stok.'.$stock->status" /></x-slot:badge>
    <div class="px-5 py-5"><x-facts :items="['Stok sekarang' => angka($stock->qty_on_hand).' '.$stock->variant->unit, 'Stok minimum' => angka($stock->min_stock).' '.$stock->variant->unit]" /></div>
    <h3 class="border-t border-line px-5 pt-5 pb-2.5 text-base">Kartu stok</h3>
    <table class="dt"><thead><tr><th class="pl-5!">Waktu</th><th>Keterangan</th><th class="num">Perubahan</th><th class="num pr-5!">Saldo</th></tr></thead><tbody>
        @foreach ($movements as $m)
            <tr><td class="pl-5! whitespace-nowrap text-ink-2">{{ tanggal($m->occurred_at, 'd/m/y') }}</td><td><span class="font-medium">{{ $m->reference_type }}</span>@if ($m->reference !== '–') <span class="whitespace-nowrap text-ink-2">{{ $m->reference }}</span>@endif<span class="block text-xs text-ink-2">{{ $m->note }} · {{ $m->user->name }}</span></td><td @class(['num font-medium', 'text-success' => $m->qty > 0, 'text-danger' => $m->qty < 0])>{{ $m->qty > 0 ? '+' : '' }}{{ angka($m->qty) }}</td><td class="num pr-5!">{{ angka($m->balance) }}</td></tr>
        @endforeach
    </tbody></table>
    <p class="px-5 py-4 text-xs text-ink-2">Menampilkan {{ $movements->count() }} pergerakan terakhir.</p>
    <x-slot:footer>@can('stock.adjust')<x-button variant="primary" :href="route('stock.opname', ['varian' => $stock->variant_id])">Sesuaikan stok</x-button>@endcan</x-slot:footer>
</x-panel>
