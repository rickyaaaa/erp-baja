{{-- Aksi utama menempel di bawah layar --}}
<div {{ $attributes->class('card sticky bottom-3 z-10 mt-auto flex flex-wrap items-center justify-end gap-2 px-4 max-sm:[&>.btn]:flex-1 max-sm:[&>p]:w-full py-3 shadow-[0_8px_24px_-12px_rgb(16_24_40/0.25)] md:px-5') }}>{{ $slot }}</div>
