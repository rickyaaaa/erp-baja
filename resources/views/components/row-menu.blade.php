{{-- Menu titik tiga pada baris tabel --}}
@props(['id', 'label' => 'Aksi lain'])
<x-icon-button icon="ellipsis" :label="$label" popovertarget="{{ $id }}" class="-my-1" />
<x-dropdown :id="$id">{{ $slot }}</x-dropdown>
