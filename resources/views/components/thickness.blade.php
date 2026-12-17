{{--
    Tanda tebal: penampang plat dengan tinggi sebanding ketebalan (1 mm = 1 px, maks 14).
    Membantu membedakan varian yang namanya sama.
--}}
@props(['mm' => 1, 'dynamic' => false])
<span {{ $attributes->class('inline-flex h-4 w-5 shrink-0 items-center') }} aria-hidden="true">
    @if ($dynamic)
        <span class="block w-full bg-primary" :style="`height:${Math.min(14, Math.max(1, option.thickness))}px`"></span>
    @else
        <span class="block w-full bg-primary" style="height: {{ min(14, max(1, $mm)) }}px"></span>
    @endif
</span>
