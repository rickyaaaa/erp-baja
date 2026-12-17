<x-base-layout title="Lupa password">
    <main class="flex min-h-dvh flex-col bg-white px-6 py-8 sm:px-12">
        <x-logo />
        <div class="mx-auto my-auto w-full max-w-[400px] py-12">
            <h1 class="text-2xl tracking-[-0.02em]">Lupa password?</h1>
            <p class="mt-2 text-ink-2">Hubungi pemilik toko untuk membuat password baru.</p>
            <ol class="mt-6 space-y-4">
                @foreach (['Pemilik toko membuka menu Pengaturan, lalu Pengguna.', 'Pada nama Anda, pilih Reset password dan isi password sementara.', 'Masuk dengan password itu, lalu buat password baru milik Anda sendiri.'] as $n => $text)<li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary">{{ $n + 1 }}</span><span>{{ $text }}</span></li>@endforeach
            </ol>
            <x-button :href="route('login')" variant="primary" icon="arrow-left" class="mt-8">Kembali ke halaman masuk</x-button>
        </div>
    </main>
</x-base-layout>
