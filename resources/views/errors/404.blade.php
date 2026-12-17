@auth
<x-app-layout title="Halaman tidak ditemukan"><x-empty-state class="my-auto" icon="search" title="Halaman tidak ditemukan" text="Tautan mungkin sudah berubah, atau datanya bukan bagian akun Anda."><x-button :href="route('dashboard')" variant="primary">Ke dashboard</x-button></x-empty-state></x-app-layout>
@else
<x-base-layout title="Halaman tidak ditemukan"><main class="flex min-h-dvh items-center justify-center bg-white"><x-empty-state icon="search" title="Halaman tidak ditemukan" text="Tautan mungkin sudah berubah, atau datanya bukan bagian akun Anda."><x-button :href="route('login')" variant="primary">Ke halaman masuk</x-button></x-empty-state></main></x-base-layout>
@endauth
