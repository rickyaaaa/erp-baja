<x-app-layout title="Perusahaan & dokumen">
    <x-form :action="route('settings.save')" files class="page">
        <x-page-header title="Perusahaan & dokumen" description="Tampil di dokumen dan dipakai sebagai nilai awal." />
        <x-form-section title="Profil perusahaan" description="Tampil sebagai kop invoice dan surat jalan.">
            <x-input label="Nama perusahaan" name="name" :value="$s['company']['name']" wrap="sm:col-span-2" /><x-textarea label="Alamat" name="address" :value="$s['company']['address']" wrap="sm:col-span-2" /><x-input label="Telepon" name="phone" type="tel" :value="$s['company']['phone']" /><x-input label="Email" name="email" type="email" :value="$s['company']['email']" /><x-input label="NPWP" name="tax_id" :value="$s['company']['tax_id']" optional />
            <x-field label="Logo" for="f-logo" hint="PNG atau SVG, maksimal 1 MB." optional><div class="flex items-center gap-3" x-data="{ src: {{ Js::from($s['company']['logo'] ?? null) }} }"><span class="flex size-12 shrink-0 items-center justify-center rounded-md border border-line"><img x-show="src" x-cloak :src="src" alt="Pratinjau logo" class="max-h-10 max-w-10"><span x-show="!src"><x-logo :word="false" /></span></span><input id="f-logo" type="file" name="logo" accept="image/png,image/svg+xml" class="w-full min-w-0 text-sm file:mr-3 file:h-9 file:rounded-md file:border file:border-solid file:border-line file:bg-white file:px-3 file:font-medium" @change="src = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : src"></div></x-field>
        </x-form-section>
        <x-form-section title="Nomor dokumen" description="Berurutan dan dimulai ulang tiap tahun. Gunakan {nomor} dan {tahun}.">
            @foreach (['invoice' => 'Invoice', 'purchase' => 'Pembelian', 'delivery' => 'Surat jalan'] as $key => $label)
                <div x-data="{ format: {{ Js::from($s['documents'][$key]) }} }"><x-input :label="$label" :name="'format_'.$key" x-model="format" x-effect="$el.setCustomValidity(format.includes('{nomor}') ? '' : 'Format harus memuat {nomor}.')" /><p class="mt-1.5 text-xs text-ink-2">Contoh: <span class="font-medium text-ink" x-text="format.replace('{nomor}', '001').replace('{tahun}', '{{ date('Y') }}')"></span></p></div>
            @endforeach
        </x-form-section>
        <x-form-section title="Nilai bawaan" description="Dipakai saat data baru dibuat, dan bisa diubah per data.">
            <x-input label="Komisi penjualan" name="commission_rate" type="number" min="0" max="100" step="0.05" suffix="%" :value="$s['commission_rate']" hint="Perubahan hanya berlaku untuk invoice berikutnya." /><x-input label="Target margin" name="target_margin" type="number" min="0" max="95" step="0.5" suffix="%" :value="$s['target_margin']" hint="Dihitung dari harga jual." /><x-input label="Termin pelanggan" name="default_term" type="number" min="0" suffix="hari" :value="$s['default_term']" />
        </x-form-section>
        <x-form-actions><x-button type="submit" variant="primary">Simpan pengaturan</x-button></x-form-actions>
    </x-form>
    @unless (app()->isProduction())
        <x-form-section title="Data contoh" description="Hanya ada di versi prototype."><div class="sm:col-span-2"><p class="mb-3 text-sm">Isi ulang 12 bulan data contoh yang dihitung sampai hari ini. Semua transaksi dan perubahan yang dibuat selama mencoba akan diganti.</p><x-confirm-button :action="route('settings.reset')" danger icon="refresh-cw" title="Muat ulang data contoh?" text="Semua data sekarang dihapus dan diganti data contoh baru. Perubahan ini tidak bisa dibatalkan." ok="Hapus dan muat ulang">Muat ulang data contoh</x-confirm-button></div></x-form-section>
    @endunless
</x-app-layout>
