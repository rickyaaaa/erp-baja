<x-base-layout title="Ganti password">
    <main class="flex min-h-dvh flex-col bg-white px-6 py-8 sm:px-12">
        <x-logo />
        <div class="mx-auto my-auto w-full max-w-[400px] py-12">
            <h1 class="text-2xl tracking-[-0.02em]">Buat password baru</h1>
            <p class="mt-1.5 text-ink-2">Akun Anda memakai password sementara. Ganti dulu sebelum mulai memakai aplikasi.</p>
            <x-form :action="route('password.update')" class="mt-7 grid gap-4">@include('auth.password-fields', ['current' => ! auth()->user()->must_change_password])<x-button type="submit" variant="primary">Simpan dan lanjutkan</x-button></x-form>
            <form method="post" action="{{ route('logout') }}" class="mt-4 text-sm">@csrf<button class="link">Keluar dari akun ini</button></form>
        </div>
    </main>
    <x-toast />
</x-base-layout>
