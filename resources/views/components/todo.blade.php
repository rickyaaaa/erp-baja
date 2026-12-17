{{-- Daftar hal yang menunggu tindakan; isinya sama dengan lonceng notifikasi --}}
@php $items = App\Modules\Core\Support\Notifications::for(auth()->user()); @endphp
<x-section title="Perlu dikerjakan" flush {{ $attributes }}>
    @if (! $items)
        <x-empty-state icon="circle-check" title="Semua beres" text="Tidak ada yang menunggu tindakan Anda hari ini." />
    @else
        <ul class="border-t border-line pb-1.5">
            @foreach ($items as $n)
                <li class="relative flex items-center gap-3.5 px-5 py-3 hover:bg-soft">
                    <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md', 'bg-danger-soft text-danger' => $n['urgent'], 'bg-primary-soft text-primary' => ! $n['urgent']])><x-icon :name="$n['icon']" class="size-4.5" /></span>
                    <span class="min-w-0 flex-1"><a href="{{ $n['url'] }}" class="block font-medium after:absolute after:inset-0">{{ $n['title'] }}</a><span class="block text-sm text-ink-2">{{ $n['text'] }}</span></span>
                    <x-icon name="chevron-right" class="text-muted" />
                </li>
            @endforeach
        </ul>
    @endif
</x-section>
