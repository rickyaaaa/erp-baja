@php
    $user = auth()->user();
    $notices = App\Modules\Core\Support\Notifications::for($user);
    $canSwitch = App\Modules\Core\Support\BranchContext::canSwitch();
    $branchId = App\Modules\Core\Support\BranchContext::id();
    $branchLabel = App\Modules\Core\Support\BranchContext::label();
@endphp
<div class="no-print sticky top-0 z-20 flex h-16 shrink-0 items-center gap-1 bg-canvas px-3 md:px-5">
    <x-icon-button icon="menu" label="Buka menu" data-open="nav" class="hover:bg-white lg:hidden" />
    <x-icon-button icon="panel-left" label="Lipat atau buka menu samping" data-toggle-rail class="hover:bg-white max-lg:hidden" />

    @if ($canSwitch)
        <button type="button" class="btn btn-ghost min-w-0 shrink hover:bg-white" popovertarget="menu-cabang" aria-label="Cabang aktif: {{ $branchLabel }}. Ganti cabang"><x-icon name="store" /><span class="truncate text-ink">{{ $branchLabel }}</span><x-icon name="chevron-down" class="size-3.5" /></button>
        <x-dropdown id="menu-cabang" side="start" class="w-60">
            <form method="post" action="{{ route('branch.switch') }}">@csrf
                @foreach (['' => 'Semua cabang'] + App\Modules\Core\Data\Store::branchOptions() as $id => $name)
                    <button class="menu-item" name="branch" value="{{ $id }}"><span class="flex-1">{{ $name }}</span>@if ((string) $branchId === (string) $id)<x-icon name="check" class="text-primary" /><span class="sr-only">(aktif)</span>@endif</button>
                @endforeach
            </form>
        </x-dropdown>
    @else
        <span class="flex min-w-0 items-center gap-2 px-2 text-sm font-medium"><x-icon name="store" class="text-ink-2" /><span class="truncate">{{ $branchLabel }}</span></span>
    @endif

    <span class="ml-auto"></span>
    @unless (app()->isProduction())<span class="mr-2 hidden rounded-full border border-line bg-white px-3 py-1 text-xs text-ink-2 md:block">Data contoh</span>@endunless

    <button type="button" class="btn btn-ghost btn-sm btn-icon hover:bg-white" popovertarget="menu-notif" aria-label="Notifikasi, {{ count($notices) }} perlu perhatian" title="Notifikasi"><span class="relative"><x-icon name="bell" class="size-5" />@if ($notices)<span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-danger ring-2 ring-canvas"></span>@endif</span></button>
    <x-dropdown id="menu-notif" class="w-80 max-w-[calc(100vw-1rem)]">
        <p class="px-2.5 pt-2 pb-1.5 font-medium">Perlu perhatian</p>
        @forelse ($notices as $n)
            <a href="{{ $n['url'] }}" class="menu-item items-start py-2"><x-icon :name="$n['icon']" class="mt-0.5 text-ink-2" /><span><span class="block font-medium">{{ $n['title'] }}</span><span class="block text-xs text-ink-2">{{ $n['text'] }}</span></span></a>
        @empty<p class="px-2.5 pb-3 text-ink-2">Tidak ada yang menunggu tindakan Anda.</p>@endforelse
    </x-dropdown>

    <button type="button" class="ml-1 flex shrink-0 items-center gap-2.5 rounded-md p-1 text-left hover:bg-white" popovertarget="menu-profil" aria-label="Menu profil {{ $user->name }}">
        <span class="flex size-8.5 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white">{{ $user->initials() }}</span>
        <span class="pr-1.5 max-md:hidden"><span class="block text-sm leading-tight font-medium">{{ $user->name }}</span><span class="block text-xs text-ink-2">{{ $user->roleLabel() }}</span></span>
    </button>
    <x-dropdown id="menu-profil" class="w-60">
        <div class="border-b border-line px-2.5 pt-1.5 pb-2.5 md:hidden"><p class="font-medium">{{ $user->name }}</p><p class="text-xs text-ink-2">{{ $user->roleLabel() }}</p></div>
        <a href="{{ route('profile') }}" class="menu-item"><x-icon name="user" />Profil saya</a>
        <a href="{{ route('profile') }}#password" class="menu-item"><x-icon name="key-round" />Ubah password</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="menu-item"><x-icon name="log-out" />Keluar</button></form>
    </x-dropdown>
</div>
