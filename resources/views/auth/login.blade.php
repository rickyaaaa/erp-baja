<x-base-layout title="Masuk">
    <main class="grid min-h-dvh bg-white lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="flex flex-col px-6 py-8 sm:px-12">
            <x-logo />
            <div class="my-auto w-full max-w-[360px] py-12 lg:mx-auto">
                <h1 class="text-2xl tracking-[-0.02em]">Masuk ke akun Anda</h1>
                <p class="mt-1.5 text-ink-2">{{ $accounts ? 'Pilih peran demo di bawah untuk langsung masuk.' : 'Gunakan email dan password dari pemilik toko.' }}</p>

                <form method="post" action="{{ route('login.attempt') }}" class="mt-7 space-y-4" data-validate novalidate>
                    @csrf
                    <x-input label="Email" name="email" id="email" type="email" autocomplete="username" autofocus :aria-invalid="$errors->has('email') ? 'true' : null" />
                    <x-field label="Password" for="password">
                        <div class="relative" x-data="{ show: false }">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" class="input pr-11" required data-label="Password" autocomplete="current-password">
                            <button type="button" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-md text-ink-2 hover:text-ink" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password"><x-icon name="eye" x-show="!show" /><x-icon name="eye-off" x-show="show" x-cloak /></button>
                        </div>
                    </x-field>
                    <x-button type="submit" variant="primary" class="w-full">Masuk</x-button>
                </form>
                <p class="mt-4 text-sm"><a class="link" href="{{ route('password.request') }}">Lupa password?</a></p>

                @if ($accounts)
                    <form method="post" action="{{ route('login.demo') }}" class="mt-9 border-t border-line pt-5" aria-labelledby="demo-login-heading">
                        @csrf
                        <h2 id="demo-login-heading" class="text-sm">Masuk sebagai</h2>
                        @error('demo')
                            <p class="mt-2 text-sm" role="alert">{{ $message }}</p>
                        @enderror
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            @foreach ($accounts as $account)
                                <x-button type="submit" name="role" value="{{ $account['role'] }}">{{ App\Models\User::ROLES[$account['role']] }}</x-button>
                            @endforeach
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Penampang plat pada skala sebenarnya antar ketebalan --}}
        <div class="hidden flex-col justify-center bg-primary px-16 text-white lg:flex" aria-hidden="true">
            <dl class="mx-auto w-full max-w-[460px] space-y-6">
                @foreach ([1, 2, 3, 4, 5, 6, 8, 10, 12] as $mm)
                    <div class="grid grid-cols-[1fr_56px] items-center gap-6"><dd class="bg-white" style="height: {{ $mm * 2 }}px"></dd><dt class="text-sm tabular-nums">{{ $mm }} mm</dt></div>
                @endforeach
            </dl>
            <p class="mx-auto mt-12 w-full max-w-[460px] text-lg">Setiap ketebalan dan ukuran punya stok, harga beli, dan margin sendiri.</p>
        </div>
    </main>
</x-base-layout>
