@php
    $user = auth()->user(); $showMargin = $user->can('view-margin');
    $title = $draft ? 'Ubah '.$draft->invoice_number : 'Penjualan baru';
    $config = [
        'mode' => 'sale', 'branch' => $branch ?? array_key_first($branches), 'party' => $customerId, 'discount' => $draft?->discount ?? 0,
        'term' => $draft ? (int) $draft->invoice_date->copy()->startOfDay()->diffInDays($draft->due_date) : 0,
        'rows' => collect($draft?->items)->map(fn ($i) => ['variant_id' => $i->variant_id, 'qty' => $i->qty, 'price' => $i->unit_price, 'discount' => $i->discount])->all(),
    ];
@endphp
<x-app-layout :title="$title" :crumbs="['Penjualan' => route('sales.index')]">
    <x-source name="variants" :options="$variants" /><x-source name="customers" :options="$customers" />
    <x-form :action="$draft ? route('sales.update', $draft->id) : route('sales.store')" class="page" x-data="lineEditor({{ Js::from($config) }})">
        <x-page-header :title="$title" :description="$draft ? 'Draft belum mengurangi stok. Terbitkan kalau isinya sudah benar.' : 'Pilih pelanggan, isi barang, lalu terbitkan.'" />

        <section class="card p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2" @choose.stop="chooseParty($event.detail)">
                    <x-combobox source="customers" name="customer_id" label="Pelanggan" :value="$customerId" placeholder="Cari nama atau kode pelanggan" required />
                    <p class="mt-1.5 text-xs text-ink-2" x-show="party" x-cloak><span x-text="party?.address"></span><span x-show="party?.owed > 0">. Piutang berjalan <span class="font-medium tabular-nums" x-text="$rp(party?.owed)"></span></span></p>
                </div>
                <x-input label="Tanggal" name="invoice_date" type="date" :value="($draft?->invoice_date ?? today())->format('Y-m-d')" :max="today()->format('Y-m-d')" />
                <x-input label="Termin" name="term" type="number" min="0" max="365" suffix="hari" x-model.number="term" hint="0 berarti tunai." />
                @if ($user->role === 'sales')
                    <x-input label="Salesperson" name="salesperson" :value="$user->name" readonly hint="Komisi tercatat atas nama Anda." wrap="sm:col-span-2" />
                @else
                    <x-select label="Salesperson" name="salesperson_employee_id" :options="$salespeople" :value="$draft?->salesperson_employee_id" placeholder="Pilih salesperson" hint="Penerima komisi penjualan ini." wrap="sm:col-span-2" />
                @endif
                @if ($user->role === 'owner')
                    @if ($branch)<input type="hidden" name="branch_id" value="{{ $branch }}">@else<x-select label="Cabang penjual" name="branch_id" :options="$branches" x-model="$store.branch" hint="Stok diambil dari cabang ini." wrap="sm:col-span-2" />@endif
                @endif
            </div>
        </section>

        <x-line-item-editor mode="sale" />

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_420px]">
            <section class="card space-y-4 p-5">
                <x-textarea label="Catatan" name="note" :value="$draft?->note" optional />
                <div x-show="balance > 0 && party?.limit > 0 && (party?.owed ?? 0) + balance > party?.limit" x-cloak><x-alert variant="warning" title="Melewati batas kredit">Piutang pelanggan akan menjadi <span class="tabular-nums" x-text="$rp((party?.owed ?? 0) + balance)"></span>, batasnya <span class="tabular-nums" x-text="$rp(party?.limit)"></span>.</x-alert></div>
                @if ($showMargin)
                    <div class="field" x-show="lowCount > 0" x-cloak>
                        <x-alert variant="warning" title="Margin di bawah target"><span x-text="lowCount"></span> baris di bawah target margin. Draft tetap bisa disimpan; untuk menerbitkan, centang konfirmasi di bawah.</x-alert>
                        <label class="mt-3 flex items-start gap-3"><input type="checkbox" name="margin_confirmed" value="1" class="mt-0.5 size-4 shrink-0"><span class="text-sm">Saya paham marginnya di bawah target dan tetap ingin menerbitkan invoice ini.</span></label>
                    </div>
                @endif
            </section>
            <section class="card p-5">
                <h2 class="text-lg">Ringkasan</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-ink-2">Subtotal</dt><dd class="tabular-nums" x-text="$rp(subtotal)"></dd></div>
                    <div class="field flex flex-wrap items-center justify-between gap-x-4"><dt><label for="f-discount" class="text-ink-2">Diskon invoice</label></dt><dd class="w-40"><input id="f-discount" name="discount" class="input text-right tabular-nums" inputmode="numeric" placeholder="0" x-money="discount" :aria-invalid="discount > subtotal && subtotal > 0"></dd></div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-base font-semibold">Total</dt><dd class="text-2xl font-semibold tracking-[-0.02em] tabular-nums" x-text="$rp(total)"></dd></div>
                    @if ($showMargin)<div class="flex justify-between gap-4" x-show="filled.length" x-cloak><dt class="text-ink-2">Margin transaksi</dt><dd class="tabular-nums" :class="lowCount && 'font-medium text-warning'" x-text="pct(totalMargin)"></dd></div>@endif
                    <div class="flex items-center justify-between gap-2"><dt><label for="f-paid" class="text-ink-2">Dibayar sekarang</label></dt><dd class="flex items-center gap-1"><button type="button" class="btn btn-ghost btn-sm text-primary" @click="paid = total">Lunas</button><input id="f-paid" name="paid" class="input w-40 text-right tabular-nums" inputmode="numeric" placeholder="0" x-money="paid"></dd></div>
                    <div class="flex items-center justify-between gap-4" x-show="paid > 0" x-cloak><dt><label for="f-method" class="text-ink-2">Cara bayar</label></dt><dd class="w-40"><select id="f-method" name="method" class="input"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-2">Sisa menjadi piutang</dt><dd class="font-medium tabular-nums" x-text="$rp(balance)"></dd></div>
                </dl>
            </section>
        </div>

        <x-form-actions>
            <p class="mr-auto text-sm"><span class="text-ink-2">Total</span> <span class="ml-1 text-lg font-semibold tabular-nums" x-text="$rp(total)"></span></p>
            <x-button :href="$draft ? route('sales.show', $draft->id) : route('sales.index')" variant="ghost" class="max-sm:hidden">Batal</x-button>
            <x-button type="submit" name="then" value="draft" icon="save" class="max-sm:px-3">Simpan draft</x-button>
            <x-button type="submit" name="then" value="print" icon="printer" class="max-md:hidden">Terbitkan &amp; cetak</x-button>
            <x-button type="submit" name="then" value="issue" variant="primary">Terbitkan</x-button>
        </x-form-actions>
    </x-form>
</x-app-layout>
