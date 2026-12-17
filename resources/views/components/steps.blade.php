{{-- Pelacak langkah dokumen. :steps="[['label' => 'Draft', 'done' => true, 'note' => '12 Des']]" --}}
@props(['steps', 'label' => 'Progres'])
@php $current = collect($steps)->search(fn ($s) => ! $s['done']); @endphp
<ol aria-label="{{ $label }}" {{ $attributes->class('grid auto-cols-fr grid-flow-col') }}>
    @foreach ($steps as $i => $s)
        <li class="relative flex min-w-0 flex-col items-center px-1 text-center" @if ($i === $current) aria-current="step" @endif>
            @unless ($loop->first)<span @class(['absolute top-3.5 right-[calc(50%+19px)] h-0.5 w-[calc(100%-38px)]', 'bg-success' => $s['done'], 'bg-line' => ! $s['done']]) aria-hidden="true"></span>@endunless
            <span @class(['relative flex size-7.5 items-center justify-center rounded-full text-xs font-semibold ring-4 ring-white', 'bg-success text-white' => $s['done'], 'border-2 border-primary bg-white text-primary' => $i === $current, 'bg-line text-ink-2' => ! $s['done'] && $i !== $current])>@if ($s['done'])<x-icon name="check" class="size-4" />@else{{ $i + 1 }}@endif</span>
            <span @class(['mt-1.5 text-sm', 'font-semibold' => $i === $current, 'font-medium' => $s['done'], 'text-ink-2' => ! $s['done'] && $i !== $current])>{{ $s['label'] }}<span class="sr-only">{{ $s['done'] ? ', selesai' : '' }}</span></span>
            <span class="text-xs text-ink-2">{{ $s['note'] ?? '' }}</span>
        </li>
    @endforeach
</ol>
