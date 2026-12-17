{{-- Tiga plat bertumpuk dengan tebal berbeda --}}
@props(['word' => true, 'light' => false])
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <svg class="size-6 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><g fill="{{ $light ? '#fff' : '#1b3a6b' }}"><rect x="2" y="3.5" width="20" height="1.5"/><rect x="2" y="8" width="20" height="3.5"/><rect x="2" y="14.5" width="20" height="6"/></g></svg>
    @if ($word)<span @class(['text-lg font-semibold tracking-[-0.02em]', 'text-white' => $light])>RetailOps</span>@endif
</span>
