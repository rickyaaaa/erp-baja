<x-panel :title="$c ? 'Ubah pelanggan' : 'Pelanggan baru'" :action="route('customers.save', $c?->id)">
    <x-input label="Nama pelanggan" name="name" :value="$c?->name" wrap="sm:col-span-2" /><x-input label="Telepon" name="phone" type="tel" :value="$c?->phone" /><x-input label="Kode" name="code" :value="$c?->code" optional hint="Dibuat otomatis bila kosong." />
    <x-textarea label="Alamat pengiriman" name="address" :value="$c?->address" wrap="sm:col-span-2" /><x-input label="Termin pembayaran" name="payment_term_days" type="number" min="0" suffix="hari" :value="$c?->payment_term_days ?? config('retailops.default_term')" hint="0 berarti tunai." /><x-currency label="Batas kredit" name="credit_limit" :value="$c?->credit_limit" optional />
    <x-toggle label="Pelanggan aktif" name="is_active" :checked="$c?->is_active ?? true" class="sm:col-span-2" />
</x-panel>
