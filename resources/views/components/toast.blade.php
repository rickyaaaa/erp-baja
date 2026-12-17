{{-- Dipanggil dari JavaScript: window.toast('Pesan', 'success' | 'danger'), atau session()->flash('toast') dari server --}}
<div id="toasts" popover="manual" role="status" aria-live="polite" data-flash="{{ session('toast') }}" class="no-print fixed inset-auto right-4 bottom-20 m-0 w-[min(380px,calc(100vw-2rem))] space-y-2 overflow-visible bg-transparent p-0"></div>
<template id="toast-template">
    <div class="flex items-start gap-2.5 rounded-lg bg-ink px-4 py-3.5 text-sm text-white">
        <span data-variant="success"><x-icon name="circle-check" class="mt-0.5 size-4 text-[#6fd3a8]" /></span><span data-variant="danger" hidden><x-icon name="circle-alert" class="mt-0.5 size-4 text-[#ffa39a]" /></span>
        <p data-message class="min-w-0 flex-1"></p>
        <button type="button" aria-label="Tutup pesan" class="-m-1 rounded-sm p-1 hover:bg-white/15"><x-icon name="x" /></button>
    </div>
</template>
