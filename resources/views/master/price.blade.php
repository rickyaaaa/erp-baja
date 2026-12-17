<x-panel :title="$v->product->name" :description="App\Modules\Core\Data\Store::spec($v).' · '.$v->sku">
    <x-form :id="'harga-'.$v->id" :action="route('prices.save', $v->id)" class="px-5 py-5"
        x-data="{ cost: {{ $v->last_cost_price }}, price: {{ $v->selling_price }}, target: {{ $v->target_margin_percent }}, pct: (n) => `${n < 0 ? '−' : ''}${Math.abs(n).toFixed(1).replace('.', ',')}%`,
            get margin() { return this.price > 0 ? (this.price - this.cost) / this.price * 100 : 0 }, get suggested() { return Math.ceil(this.cost / (1 - Math.min(this.target, 95) / 100) / 1000) * 1000 } }">
        <x-facts :items="['Harga beli terakhir' => rupiah($v->last_cost_price), 'Harga beli rata-rata' => rupiah($v->average_cost_price)]" />
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="field"><span class="label">Harga jual (Rp)</span><input name="price" inputmode="numeric" class="input text-right tabular-nums" x-money="price" required data-label="Harga jual"></label>
            <label class="field"><span class="label">Target margin (%)</span><input name="target" type="number" min="0" max="95" step="0.5" class="input text-right tabular-nums" x-model.number="target" required data-label="Target margin"></label>
        </div>
        <dl class="mt-5 space-y-2 border-t border-line pt-4 text-sm">
            <div class="flex justify-between"><dt class="text-ink-2">Laba per {{ $v->unit }}</dt><dd class="font-medium tabular-nums" x-text="$rp(price - cost)"></dd></div>
            <div class="flex justify-between"><dt class="text-ink-2">Margin</dt><dd class="font-medium tabular-nums" :class="margin < target - 0.05 ? 'text-warning' : 'text-success'" x-text="pct(margin) + (margin < target - 0.05 ? ', di bawah target' : '')"></dd></div>
            <div class="flex items-center justify-between"><dt class="text-ink-2">Harga untuk mencapai target</dt><dd class="flex items-center gap-2"><span class="font-medium tabular-nums" x-text="$rp(suggested)"></span><button type="button" class="btn btn-secondary btn-sm" x-show="price !== suggested" @click="price = suggested">Pakai</button></dd></div>
        </dl>
    </x-form>
    <h3 class="border-t border-line px-5 pt-5 pb-2 text-base">Riwayat harga beli</h3>
    <table class="dt"><thead><tr><th class="pl-5!">Berlaku</th><th>Supplier</th><th class="num">Harga</th><th class="num pr-5!">Perubahan</th></tr></thead><tbody>@forelse ($history->take(10) as $h)<tr><td class="pl-5! whitespace-nowrap">{{ tanggal($h->effective_date) }}</td><td>{{ $h->supplier->name }}</td><td class="num">{{ rupiah($h->cost_price) }}</td><td class="num pr-5!">@if ($h->previous_price)<x-delta :value="($h->cost_price - $h->previous_price) / $h->previous_price * 100" good="down" />@else<span class="text-ink-3">Pertama</span>@endif</td></tr>@empty<tr><td colspan="4" class="pl-5! text-ink-2">Belum ada pembelian.</td></tr>@endforelse</tbody></table>
    <h3 class="px-5 pt-6 pb-2 text-base">Riwayat harga jual</h3>
    <ul class="px-5 pb-5 text-sm">@forelse ($selling as $l)<li class="flex justify-between gap-4 border-b border-line py-2"><span>{{ tanggal($l->changed_at) }} <span class="text-ink-2">{{ $l->user->name }}</span></span><span class="tabular-nums"><span class="text-ink-2">{{ rupiah($l->old_price) }} ke</span> {{ rupiah($l->new_price) }}</span></li>@empty<li class="text-ink-2">Belum pernah berubah.</li>@endforelse</ul>
    <x-slot:footer><x-button data-close>Batal</x-button><x-button type="submit" :form="'harga-'.$v->id" variant="primary">Simpan harga</x-button></x-slot:footer>
</x-panel>
