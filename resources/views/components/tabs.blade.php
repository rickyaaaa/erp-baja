{{-- Tab tautan. :items="[['label' => '', 'url' => '', 'active' => true]]" --}}
@props(['items', 'label' => 'Tampilan'])
<nav aria-label="{{ $label }}" {{ $attributes->class('no-print flex gap-6 overflow-x-auto border-b border-[#d3dae4] [scrollbar-width:none]') }}>
    @foreach ($items as $tab)<a class="tab" href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif>{{ $tab['label'] }}</a>@endforeach
</nav>
