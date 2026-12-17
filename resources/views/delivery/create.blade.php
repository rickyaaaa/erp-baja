<x-app-layout title="Surat jalan baru" :crumbs="['Pengiriman' => route('deliveries.index')]">
    <x-source name="invoices" :options="$invoices" />
    <x-form :action="route('deliveries.store')" class="page"
        x-data="{ invoice: {{ Js::from(collect($invoices)->firstWhere('id', $selected)) }}, driver: '', plate: '', plates: {{ Js::from($drivers) }} }">
        <x-page-header title="Surat jalan baru" description="Dicetak rangkap empat: Kepala Kantor, Kepala Gudang, Sopir, dan Customer." />
        <x-form-section title="Invoice" description="Hanya invoice yang belum punya surat jalan."><div class="sm:col-span-2" @choose.stop="invoice = $event.detail"><x-combobox source="invoices" name="sales_invoice_id" label="Nomor invoice" :value="$selected" placeholder="Cari nomor atau pelanggan" required /></div></x-form-section>
        <x-form-section title="Pengiriman">
            <x-input label="Tanggal kirim" name="delivery_date" type="date" :value="today()->format('Y-m-d')" />
            <x-input label="Penerima" name="recipient_name" x-bind:value="invoice?.recipient ?? ''" />
            <x-textarea label="Alamat pengiriman" name="address" wrap="sm:col-span-2" x-bind:value="invoice?.address ?? ''" />
            <x-input label="Nama sopir" name="driver_name" x-model="driver" list="daftar-sopir" autocomplete="off" @change="plate = plates[driver] ?? plate" />
            <x-input label="Nomor kendaraan" name="vehicle_number" x-model="plate" autocomplete="off" />
            <datalist id="daftar-sopir">@foreach ($drivers as $name => $plate)<option value="{{ $name }}"></option>@endforeach</datalist>
            <x-textarea label="Catatan" name="note" optional wrap="sm:col-span-2" />
        </x-form-section>
        <x-form-section title="Barang" description="Jumlah mengikuti invoice." class="sm:grid-cols-1">
            <p class="text-sm text-ink-2" x-show="!invoice">Pilih invoice untuk menampilkan barang.</p>
            <ul class="divide-y divide-line text-sm" x-show="invoice" x-cloak><template x-for="(option, i) in invoice?.items ?? []" :key="i"><li class="flex items-center gap-3 py-2.5"><x-thickness dynamic /><span class="min-w-0 flex-1"><span class="font-medium" x-text="option.name"></span> <span class="text-ink-2" x-text="option.spec"></span></span><span class="tabular-nums" x-text="`${$num(option.qty)} ${option.unit}`"></span></li></template></ul>
        </x-form-section>
        <x-form-actions><x-button :href="route('deliveries.index')" variant="ghost">Batal</x-button><x-button type="submit" variant="primary">Simpan surat jalan</x-button></x-form-actions>
    </x-form>
</x-app-layout>
