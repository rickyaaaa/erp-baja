@props(['title' => null, 'body' => ''])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14294d">
    <title>{{ $title ? "$title · RetailOps" : 'RetailOps' }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @auth<script>if (localStorage.getItem('rail:{{ auth()->id() }}')) document.documentElement.classList.add('rail')</script>@endauth
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $body }}" data-user="{{ auth()->id() }}">
{{ $slot }}
</body>
</html>
