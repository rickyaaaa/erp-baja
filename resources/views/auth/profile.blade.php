<x-app-layout title="Profil saya">
    <x-page-header title="Profil saya" :description="auth()->user()->roleLabel().(App\Modules\Core\Support\BranchContext::multi() ? ' · '.($account->branch?->name ?? 'Semua cabang') : '')" />
    <x-form :action="route('profile.save')">
        <x-form-section title="Identitas" description="Nama tampil di dokumen yang Anda buat."><x-input label="Nama" name="name" :value="$account->name" /><x-input label="Email" name="email" type="email" :value="$account->email" hint="Dipakai untuk masuk." /><div class="sm:col-span-2"><x-button type="submit" variant="primary">Simpan profil</x-button></div></x-form-section>
    </x-form>
    <x-form id="password" :action="route('password.update')">
        <x-form-section title="Password" description="Sesi berakhir otomatis setelah 120 menit tanpa aktivitas.">@include('auth.password-fields')<div class="sm:col-span-2"><x-button type="submit" variant="primary">Ganti password</x-button></div></x-form-section>
    </x-form>
    <x-section title="Login terakhir"><x-facts :items="['Waktu' => waktu($account->last_login_at), 'Alamat IP' => $account->last_login_ip]" class="max-w-md" /></x-section>
</x-app-layout>
