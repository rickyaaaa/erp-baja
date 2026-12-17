<x-app-layout title="Transfer baru" :crumbs="['Transfer antar cabang' => route('transfers.index')]">
    <x-source name="variants" :options="$variants" />
    <x-form :action="route('transfers.store')" class="page" x-init="$store.branch = '{{ $from }}'"
        x-data="{ to: '', rows: [{ key: 1, item: null, qty: 1 }], next: 2, left(r) { return Number(r.item?.stocks?.[$store.branch] ?? 0) }, over(r) { return r.item && r.qty > this.left(r) }, get payload() { return JSON.stringify(this.rows.filter((r) => r.item).map((r) => ({ variant_id: r.item.id, qty: r.qty }))) } }"
        @validate="if (rows.some((r) => !r.item || !(r.qty > 0) || over(r))) { $event.preventDefault(); window.toast('Lengkapi barang dan jumlah yang dikirim.', 'danger') }">
        <x-page-header title="Transfer baru" description="Stok berpindah setelah dikirim dan dikonfirmasi cabang tujuan." />
        <input type="hidden" name="items" :value="payload">
        <x-form-section title="Cabang">
            <x-select label="Dari" name="from_branch_id" :options="$branches" x-model="$store.branch" />
            <x-select label="Ke" name="to_branch_id" :options="$branches" placeholder="Pilih cabang tujuan" x-model="to" x-effect="$el.setCustomValidity(to && to === $store.branch ? 'Cabang tujuan harus berbeda.' : '')" />
            <x-input label="Tanggal" name="transfer_date" type="date" :value="today()->format('Y-m-d')" :max="today()->format('Y-m-d')" />
        </x-form-section>
        <x-form-section title="Barang">
            <template x-for="(row, i) in rows" :key="row.key">
                <div class="sm:col-span-2">
                    <div class="flex items-start gap-2"><div class="min-w-0 flex-1" @choose.stop="row.item = $event.detail"><x-combobox source="variants" label="Varian" :labelled="false" placeholder="Cari nama, SKU, atau ukuran" required /></div><label class="w-24"><span class="sr-only">Jumlah</span><input type="number" min="1" class="input text-right tabular-nums" x-model.number="row.qty" :aria-invalid="over(row)"></label><x-icon-button icon="trash-2" label="Hapus baris" size="md" @click="rows.length > 1 && rows.splice(i, 1)" /></div>
                    <p class="mt-1.5 text-xs" x-show="row.item" :class="over(row) ? 'font-medium text-danger' : 'text-ink-2'" x-text="over(row) ? `Stok tidak cukup. Tersedia ${$num(left(row))} ${row.item.unit}.` : `Tersedia ${$num(left(row))} ${row.item?.unit}`"></p>
                </div>
            </template>
            <div class="sm:col-span-2"><x-button variant="ghost" icon="plus" class="-ml-3" @click="rows.push({ key: next++, item: null, qty: 1 })">Tambah barang</x-button></div>
            <x-textarea label="Catatan" name="note" optional />
        </x-form-section>
        <x-form-actions><x-button :href="route('transfers.index')" variant="ghost">Batal</x-button><x-button type="submit" variant="primary">Simpan transfer</x-button></x-form-actions>
    </x-form>
</x-app-layout>
