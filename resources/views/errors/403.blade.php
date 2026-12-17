@auth
<x-app-layout title="Anda tidak memiliki akses"><x-empty-state class="my-auto" icon="lock" title="Anda tidak memiliki akses" text="Halaman ini berada di luar hak peran Anda. Bila memang dibutuhkan, hubungi pemilik toko."><x-button :href="route('dashboard')" variant="primary">Ke dashboard</x-button></x-empty-state></x-app-layout>
@else
<x-base-layout title="Anda tidak memiliki akses"><main class="flex min-h-dvh items-center justify-center bg-white"><x-empty-state icon="lock" title="Anda tidak memiliki akses" text="Halaman ini berada di luar hak peran Anda. Bila memang dibutuhkan, hubungi pemilik toko."><x-button :href="route('login')" variant="primary">Ke halaman masuk</x-button></x-empty-state></main></x-base-layout>
@endauth
