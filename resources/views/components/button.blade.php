{{-- variant: primary | secondary | ghost | danger. Menjadi <a> bila diberi href. --}}
@props(['variant' => 'secondary', 'size' => null, 'icon' => null, 'href' => null, 'type' => 'button'])
@php $class = "btn btn-$variant".($size ? " btn-$size" : ''); @endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($class) }}>@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$class, 'group/btn']) }}>
        @if ($type === 'submit')<x-icon name="loader-circle" class="hidden size-4 animate-spin group-aria-busy/btn:block" />@endif
        @if ($icon)<x-icon :name="$icon" class="size-4 group-aria-busy/btn:hidden" />@endif{{ $slot }}
    </button>
@endif
