{{-- Data untuk combobox; dirender sekali per halaman --}}
@props(['name', 'options'])
<script type="application/json" data-source="{{ $name }}">{!! json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
