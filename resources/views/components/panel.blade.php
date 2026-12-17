{{--
    Isi drawer. Dibuka lewat tautan ber-atribut data-drawer; bila dibuka langsung
    (tab baru, tanpa JavaScript) menjadi halaman penuh dengan isi yang sama.
    Beri `action` bila isinya form.
--}}
@props(['title', 'description' => null, 'action' => null])
@php $embedded = request()->hasHeader('X-Panel'); @endphp
@if ($embedded)
    @include('components.panel-body')
@else
    <x-app-layout :title="$title"><div class="card max-w-[640px] overflow-clip">@include('components.panel-body')</div></x-app-layout>
@endif
