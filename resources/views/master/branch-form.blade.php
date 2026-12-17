<x-panel :title="$b ? 'Ubah cabang' : 'Cabang baru'" :action="route('branches.save', $b?->id)">
    <x-input label="Nama cabang" name="name" :value="$b?->name" /><x-input label="Kode" name="code" :value="$b?->code" maxlength="5" hint="Dipakai pada nomor dokumen, contoh INV-KRW-001/2026." />
    <x-textarea label="Alamat" name="address" :value="$b?->address" wrap="sm:col-span-2" /><x-input label="Telepon" name="phone" type="tel" :value="$b?->phone" />
    <x-toggle label="Cabang aktif" name="is_active" :checked="$b?->is_active ?? true" class="sm:col-span-2" />
</x-panel>
