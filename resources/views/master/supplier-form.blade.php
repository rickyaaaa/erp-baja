<x-panel :title="$s ? 'Ubah supplier' : 'Supplier baru'" :action="route('suppliers.save', $s?->id)">
    <x-input label="Nama supplier" name="name" :value="$s?->name" wrap="sm:col-span-2" /><x-input label="Nama kontak" name="contact_person" :value="$s?->contact_person" /><x-input label="Telepon" name="phone" type="tel" :value="$s?->phone" />
    <x-textarea label="Alamat" name="address" :value="$s?->address" optional wrap="sm:col-span-2" /><x-input label="Termin pembayaran" name="payment_term_days" type="number" min="0" suffix="hari" :value="$s?->payment_term_days ?? 30" /><x-toggle label="Supplier aktif" name="is_active" :checked="$s?->is_active ?? true" class="sm:col-span-2" />
</x-panel>
