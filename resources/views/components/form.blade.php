{{-- Form yang menyimpan ke server tanpa meninggalkan halaman saat ada kesalahan. --}}
@props(['action', 'files' => false])
<form method="post" action="{{ $action }}" data-submit novalidate @if ($files) enctype="multipart/form-data" @endif {{ $attributes }}>@csrf{{ $slot }}</form>
