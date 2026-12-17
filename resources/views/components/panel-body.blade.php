    <div class="flex min-h-full flex-col">
        <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
            <div class="min-w-0"><div class="flex flex-wrap items-center gap-x-3 gap-y-1"><h2 class="text-lg">{{ $title }}</h2>{{ $badge ?? '' }}</div>@if ($description)<p class="mt-0.5 text-sm text-ink-2">{{ $description }}</p>@endif</div>
            @if ($embedded)<x-icon-button icon="x" label="Tutup" data-close class="-mr-1.5" />@endif
        </div>
        @if ($action)
            <x-form :action="$action" class="flex flex-1 flex-col">
                <div class="grid flex-1 content-start gap-4 p-5 sm:grid-cols-2">{{ $slot }}</div>
                <div class="sticky bottom-0 flex justify-end gap-2 border-t border-line bg-white px-5 py-3.5">@if ($embedded)<x-button data-close>Batal</x-button>@endif<x-button type="submit" variant="primary">Simpan</x-button></div>
            </x-form>
        @else
            <div class="flex-1">{{ $slot }}</div>
            @isset($footer)<div class="sticky bottom-0 flex flex-wrap justify-end gap-2 border-t border-line bg-white px-5 py-3.5">{{ $footer }}</div>@endisset
        @endif
    </div>
