{{-- <x-badge status="lunas" /> memakai kamus Status, atau :variant + :label langsung. --}}
@props(['status' => null, 'variant' => 'neutral', 'label' => null])
@php
    if ($status) {
        [$text, $variant] = App\Modules\Core\Support\Status::get($status);
        $label ??= $text;
    }
    $tone = [
        'neutral' => 'bg-soft text-ink-2', 'info' => 'bg-info-soft text-info', 'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning', 'danger' => 'bg-danger-soft text-danger', 'primary' => 'bg-primary-soft text-primary',
        'void' => 'bg-soft text-ink-2 line-through',
    ][$variant];
@endphp
<span {{ $attributes->class("badge $tone") }}>{{ $label }}</span>
