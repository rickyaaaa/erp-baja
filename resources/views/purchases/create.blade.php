@php
    $title = $draft ? 'Ubah '.$draft->po_number : 'Pembelian baru';
    $config = [
        'mode' => 'purchase', 'branch' => $branch ?? array_key_first($branches), 'party' => $draft?->supplier_id, 'discount' => $draft?->discount ?? 0, 'term' => (int) ($draft?->payment_term_days ?? 30),
        'rows' => collect($draft?->items)->map(fn ($i) => ['variant_id' => $i->variant_id, 'qty' => $i->qty, 'price' => $i->cost_price, 'discount' => $i->discount])->all(),
    ];
@endphp
<x-app-layout :title="$title" :crumbs="['Pembelian' => route('purchases.index')]">
    <x-source name="variants" :options="$variants" /><x-source name="suppliers" :options="$suppliers" />
    <x-form :action="$draft ? route('purchases.update', $draft->id) : route('purchases.store')" class="page" x-data="lineEditor({{ Js::from($config) }})">
        <x-page-header :title="$title" description="Stok bertambah dan utang terbentuk saat barang diterima." />
        <section class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2" @choose.stop="chooseParty($event.detail)"><x-combobox source="suppliers" name="supplier_id" label="Supplier" :value="$draft?->supplier_id" placeholder="Cari supplier" required /></div>
            <x-input label="Tanggal pesan" name="order_date" type="date" :value="($draft?->order_date ?? today())->format('Y-m-d')" :max="today()->format('Y-m-d')" />
            <x-input label="Termin" name="term" type="number" min="0" max="365" suffix="hari" x-model.number="term" />
            @if (auth()->user()->role === 'owner')
                @if ($branch)<input type="hidden" name="branch_id" value="{{ $branch }}">@else<x-select label="Dikirim ke cabang" name="branch_id" :options="$branches" x-model="$store.branch" hint="Stok bertambah di cabang ini." wrap="sm:col-span-2" />@endif
            @endif
        </section>
        <x-line-item-editor mode="purchase" />
        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_420px]">
            <section class="card space-y-4 p-5">
                <x-textarea label="Catatan" name="note" :value="$draft?->note" optional />
                <div x-show="rows.some((r) => costChange(r) >= 3)" x-cloak><x-alert variant="warning" title="Harga beli naik 3% atau lebih">Tinjau harga jual varian tersebut setelah barang diterima.</x-alert></div>
            </section>
            <section class="card p-5">
                <h2 class="text-lg">Ringkasan</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-ink-2">Subtotal</dt><dd class="tabular-nums" x-text="$rp(subtotal)"></dd></div>
                    <div class="field flex flex-wrap items-center justify-between gap-x-4"><dt><label for="f-discount" class="text-ink-2">Diskon pembelian</label></dt><dd class="w-40"><input id="f-discount" name="discount" class="input text-right tabular-nums" inputmode="numeric" placeholder="0" x-money="discount"></dd></div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-base font-semibold">Total</dt><dd class="text-2xl font-semibold tracking-[-0.02em] tabular-nums" x-text="$rp(total)"></dd></div>
                </dl>
            </section>
        </div>
        <x-form-actions><x-button :href="$draft ? route('purchases.show', $draft->id) : route('purchases.index')" variant="ghost" class="max-sm:hidden">Batal</x-button><x-button type="submit" name="then" value="draft" icon="save">Simpan draft</x-button><x-button type="submit" name="then" value="order" variant="primary">Simpan pesanan</x-button></x-form-actions>
    </x-form>
</x-app-layout>
