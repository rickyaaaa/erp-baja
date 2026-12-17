{{-- Aksi yang meminta konfirmasi, lalu mengirim POST ke `action`. `menu` merender sebagai item menu baris. --}}
@props(['action', 'title', 'text' => '', 'ok' => 'Lanjutkan', 'danger' => false, 'menu' => false, 'icon' => null, 'variant' => 'secondary'])
<button type="button" data-confirm="{{ $title }}" data-confirm-text="{{ $text }}" data-confirm-label="{{ $ok }}" data-confirm-action="{{ $action }}"
    @if ($danger) data-confirm-danger @endif {{ $attributes->class([$menu ? 'menu-item' : "btn btn-$variant", 'text-danger' => $danger]) }}>
    @if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}
</button>
