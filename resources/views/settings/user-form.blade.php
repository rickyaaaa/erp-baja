<x-panel :title="$u ? 'Ubah pengguna' : 'Pengguna baru'" :action="route('users.save', $u?->id)">
    <div class="contents" x-data="{ role: {{ Js::from($u?->role ?? '') }} }">
        <x-input label="Nama" name="name" :value="$u?->name" wrap="sm:col-span-2" /><x-input label="Email" name="email" type="email" :value="$u?->email" wrap="sm:col-span-2" />
        <x-select label="Peran" name="role" :options="$roles" :value="$u?->role" placeholder="Pilih peran" x-model="role" /><x-branch-select :options="$branches" :value="$u?->branch_id ?? 1" x-bind:disabled="role === 'owner'" />
        <x-select label="Tautan karyawan" name="employee_id" :options="$employees" :value="$u?->employee_id" placeholder="Tidak ditautkan" optional wrap="sm:col-span-2" x-bind:required="role === 'sales'" hint="Wajib untuk Sales supaya komisi tercatat atas namanya." />
        @unless ($u)<x-input label="Password awal" name="password" type="password" minlength="8" autocomplete="new-password" hint="Minimal 8 karakter. Wajib diganti saat masuk pertama kali." wrap="sm:col-span-2" />@endunless
    </div>
</x-panel>
