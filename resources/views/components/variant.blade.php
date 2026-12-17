{{-- Nama varian: tanda tebal, produk, lalu ketebalan & ukuran --}}
@props(['variant', 'sku' => false])
<span {{ $attributes->class('flex min-w-0 items-center gap-2.5') }}>
    <x-thickness :mm="$variant->thickness" />
    <span class="min-w-0"><span class="font-medium">{{ $variant->product->name }}</span> <span class="whitespace-nowrap text-ink-2">{{ App\Modules\Core\Data\Store::spec($variant) }}</span>@if ($sku)<span class="block text-xs text-ink-3">{{ $variant->sku }}</span>@endif</span>
</span>
