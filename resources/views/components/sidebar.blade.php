@props(['mobile' => false])
@php $groups = App\Modules\Core\Support\Navigation::groups(); $quick = App\Modules\Core\Support\Navigation::quick(); @endphp
<div class="flex min-h-full flex-col px-3 pb-5">
    <div class="flex h-16 shrink-0 items-center justify-between px-2">
        <a href="{{ route('dashboard') }}" aria-label="RetailOps, ke dashboard" class="rounded-sm">
            @unless ($mobile)<span class="nav-rail px-1.5"><x-logo :word="false" light /></span>@endunless
            <span @class(['nav-full' => ! $mobile])><x-logo light /></span>
        </a>
        @if ($mobile)<button type="button" class="btn btn-icon btn-sm text-nav-ink hover:bg-white/10 hover:text-white" data-close aria-label="Tutup menu"><x-icon name="x" /></button>@endif
    </div>

    <div @class(['mt-1', 'nav-full' => ! $mobile])><a href="{{ $quick['url'] }}" class="btn btn-accent w-full"><x-icon name="plus" />{{ $quick['label'] }}</a></div>

    <nav aria-label="Menu utama" @class(['mt-4', 'nav-full' => ! $mobile])>
        @foreach ($groups as $label => $items)
            @if ($label)<p class="mt-5 mb-1.5 px-3 text-xs text-nav-ink/75">{{ $label }}</p>@endif
            <div class="space-y-0.5">
                @foreach ($items as $item)
                    @if ($item['children'])
                        <details class="nav-group" @if ($item['active']) open data-active @endif>
                            <summary class="nav-item list-none [&::-webkit-details-marker]:hidden"><x-icon :name="$item['icon']" class="size-5" /><span class="flex-1">{{ $item['label'] }}</span><x-icon name="chevron-right" class="nav-caret size-4 opacity-60 transition-transform duration-150" /></summary>
                            <div class="mt-0.5 ml-5.5 space-y-0.5 border-l border-white/15 pb-1 pl-2.5">@foreach ($item['children'] as $child)<a class="nav-item h-8.5 font-normal" href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a>@endforeach</div>
                        </details>
                    @else
                        <a class="nav-item" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" class="size-5" />{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    @unless ($mobile)
        <nav aria-label="Menu utama ringkas" class="nav-rail mt-1">
            <a href="{{ $quick['url'] }}" class="btn btn-accent w-full px-0" aria-label="{{ $quick['label'] }}" title="{{ $quick['label'] }}"><x-icon name="plus" class="size-5" /></a>
            @foreach ($groups as $label => $items)
                <div @class(['space-y-0.5 pt-3', 'mt-3 border-t border-white/15' => $label])>
                    @foreach ($items as $item)
                        @if ($item['children'])
                            <button type="button" class="nav-item justify-center px-0" popovertarget="rail-{{ $item['icon'] }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" class="size-5" /></button>
                            <x-dropdown id="rail-{{ $item['icon'] }}" side="right"><p class="px-2.5 py-1.5 text-xs font-medium text-ink-2">{{ $item['label'] }}</p>@foreach ($item['children'] as $child)<a class="menu-item" href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a>@endforeach</x-dropdown>
                        @else
                            <a class="nav-item justify-center px-0" href="{{ $item['url'] }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" class="size-5" /></a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>
    @endunless
</div>
