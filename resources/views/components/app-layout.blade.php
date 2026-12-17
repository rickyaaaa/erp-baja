{{-- Kerangka aplikasi. :crumbs="['Penjualan' => route('sales.index')]" --}}
@props(['title', 'crumbs' => []])
<x-base-layout :title="$title">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2">Lewati ke isi</a>
    <div class="shell min-h-dvh">
        <aside class="sticky top-0 hidden h-dvh overflow-y-auto bg-nav [scrollbar-color:#3b5482_transparent] [scrollbar-width:thin] lg:block"><x-sidebar /></aside>
        <div class="flex min-h-dvh min-w-0 flex-col">
            <x-topbar />
            <main id="isi" class="page mx-auto w-full max-w-[1480px] px-4 pt-1 pb-6 outline-none md:px-6" tabindex="-1">
                @if ($crumbs)
                    <nav aria-label="Breadcrumb" class="no-print -mb-2"><ol class="flex min-w-0 items-center gap-1.5 text-sm text-ink-2">
                        @foreach ($crumbs as $label => $url)<li class="flex shrink-0 items-center gap-1.5"><a href="{{ $url }}" class="rounded-sm hover:text-ink hover:underline">{{ $label }}</a><x-icon name="chevron-right" class="size-3.5 text-muted" /></li>@endforeach
                        <li class="truncate" aria-current="page">{{ $title }}</li>
                    </ol></nav>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    <dialog id="nav" class="drawer-nav" aria-label="Menu"><x-sidebar mobile /></dialog>
    <dialog id="drawer" class="drawer" aria-label="Detail"><div data-drawer-body class="h-full overflow-y-auto"></div></dialog>
    <template id="drawer-skeleton">
        <div class="space-y-4 p-5" role="status" aria-label="Memuat"><div class="skeleton h-6 w-1/2"></div><div class="skeleton h-4 w-1/3"></div><div class="skeleton mt-8 h-24 w-full"></div>@for ($i = 0; $i < 5; $i++)<div class="skeleton h-5 w-full"></div>@endfor</div>
    </template>
    <template id="drawer-error">
        <div class="p-5"><div class="flex justify-end"><x-icon-button icon="x" label="Tutup" data-close /></div><x-empty-state icon="circle-alert" title="Tidak dapat dibuka"><p class="text-sm text-ink-2" data-text></p></x-empty-state></div>
    </template>
    <x-confirm-dialog />
    <x-toast />
</x-base-layout>
