{{-- Kartu form: judul di kiri, field di kanan pada layar lebar --}}
@props(['title', 'description' => null])
<section class="card grid gap-x-10 gap-y-4 p-5 lg:grid-cols-[220px_minmax(0,760px)]">
    <div><h2 class="text-lg">{{ $title }}</h2>@if ($description)<p class="mt-0.5 text-sm text-ink-2">{{ $description }}</p>@endif</div>
    <div {{ $attributes->class('grid content-start gap-4 sm:grid-cols-2') }}>{{ $slot }}</div>
</section>
