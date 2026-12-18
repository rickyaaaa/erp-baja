@php
    $user = auth()->user();
    $open = App\Modules\Reporting\Services\Metrics::isOpen($inv); $overdue = $open && $inv->due_date < today();
    $issued = ! in_array($inv->status, ['draft', 'batal']); $left = $inv->total - $inv->paid_amount; $sent = $inv->delivery && $inv->delivery->status !== 'draft';
    $paidShare = $inv->total > 0 ? min(100, $inv->paid_amount / $inv->total * 100) : 0;
    $canPay = $open && $user->can('receivables.manage'); $canCancel = $inv->status === 'draft' ? $user->can('sales.create') : $inv->status === 'terkirim' && ! $sent && $user->can('sales.manage');
    $steps = [
        ['label' => 'Draft', 'done' => true, 'note' => tanggal($inv->created_at, 'j M')],
        ['label' => 'Terbit', 'done' => $issued, 'note' => $issued ? tanggal($inv->invoice_date, 'j M') : 'Stok belum berkurang'],
        ['label' => 'Dikirim', 'done' => $sent, 'note' => $sent ? tanggal($inv->delivery->delivery_date, 'j M') : ($inv->delivery ? 'Surat jalan siap' : 'Belum ada surat jalan')],
        ['label' => 'Lunas', 'done' => $inv->status === 'lunas', 'note' => $inv->status === 'lunas' ? tanggal(collect($inv->payments)->last()?->payment_date, 'j M') : ($issued ? 'Tempo '.tanggal($inv->due_date, 'j M') : '')],
    ];
@endphp
<x-app-layout :title="$inv->invoice_number" :crumbs="['Penjualan' => route('sales.index')]">
    <x-page-header :title="$inv->invoice_number" :description="$inv->customer->name.' · '.tanggal($inv->invoice_date, 'j F Y')">
        <x-slot:badge><x-badge :status="$inv->status" />@if ($overdue)<span class="text-sm font-medium text-danger">Lewat {{ (int) $inv->due_date->diffInDays(today()) }} hari</span>@endif</x-slot:badge>
        <x-slot:actions>
            @if ($canCancel)
                <x-confirm-button :action="route('sales.cancel', $inv->id)" variant="ghost" danger icon="ban" title="Batalkan invoice ini?" :text="$inv->status === 'draft' ? $inv->invoice_number.' ditandai dibatalkan. Stok tidak terpengaruh.' : 'Stok dikembalikan dan komisi invoice ini dihapus.'" ok="Batalkan invoice">Batalkan</x-confirm-button>
            @endif
            <x-button icon="printer" :href="route('sales.print', $inv->id)">Cetak</x-button>
            @if ($inv->status === 'draft')
                @can('sales.create')
                    <x-button icon="pencil" :href="route('sales.edit', $inv->id)">Ubah</x-button>
                    @php $low = auth()->user()->can('view-margin') ? App\Modules\Sales\Services\SalesService::lowMargin($inv) : []; @endphp
                    @if ($low)
                        <x-confirm-button :action="route('sales.issue', [$inv->id, 'margin_confirmed' => 1])" variant="primary" icon="send" title="Margin di bawah target. Tetap terbitkan?" :text="'Margin '.implode(', ', $low).' di bawah target. Stok langsung berkurang dan komisi tercatat.'" ok="Tetap terbitkan">Terbitkan invoice</x-confirm-button>
                    @else
                        <x-confirm-button :action="route('sales.issue', $inv->id)" variant="primary" icon="send" title="Terbitkan invoice?" text="Stok langsung berkurang dan komisi tercatat." ok="Terbitkan">Terbitkan invoice</x-confirm-button>
                    @endif
                @endcan
            @elseif ($issued)
                @if ($inv->delivery)<x-button icon="truck" :href="route('deliveries.show', $inv->delivery->id)">Surat jalan</x-button>
                @elsecan('deliveries.manage')<x-button icon="truck" :href="route('deliveries.create', ['invoice' => $inv->id])">Buat surat jalan</x-button>@endif
                @if ($canPay)<x-button variant="primary" icon="banknote" data-open="bayar">Catat pembayaran</x-button>@endif
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($inv->status !== 'batal')<section class="card px-3 py-5 md:px-5"><x-steps :steps="$steps" label="Progres invoice" /></section>@endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="page">
            <x-section title="Barang" flush>@include('sales.items')</x-section>
            <x-section title="Riwayat pembayaran" flush>
                @forelse ($inv->payments as $p)
                    <div class="flex items-center justify-between gap-4 border-t border-line px-5 py-3 text-sm"><div><p class="font-medium">{{ tanggal($p->payment_date, 'j M Y') }}</p><p class="text-ink-2">{{ collect([$p->method === 'cash' ? 'Tunai' : 'Transfer', $p->reference_number, $p->note, 'dicatat '.$p->user->name])->filter()->implode(' · ') }}</p></div><span class="font-semibold whitespace-nowrap tabular-nums">{{ rupiah($p->amount) }}</span></div>
                @empty<p class="border-t border-line px-5 py-4 text-sm text-ink-2">{{ $inv->status === 'draft' ? 'Pembayaran bisa dicatat setelah invoice terbit.' : 'Belum ada pembayaran.' }}</p>@endforelse
            </x-section>
        </div>
        <div class="page max-xl:order-first">
            <x-section :title="$issued ? 'Tagihan' : 'Total'">
                @if ($issued)
                    <p class="text-sm text-ink-2">{{ $left > 0 ? 'Sisa yang harus dibayar' : 'Sudah dibayar penuh' }}</p>
                    <p @class(['text-3xl font-semibold tracking-[-0.02em] tabular-nums', 'text-success' => $left <= 0])>{{ rupiah($left > 0 ? $left : $inv->total) }}</p>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-line" role="img" aria-label="Terbayar {{ persen($paidShare, 0) }}"><div class="h-full rounded-full bg-success" style="width: {{ $paidShare }}%"></div></div>
                    <p class="mt-1.5 mb-4 text-xs text-ink-2">Terbayar {{ persen($paidShare, 0) }}, jatuh tempo {{ tanggal($inv->due_date, 'j F Y') }}</p>
                @endif
                <dl @class(['space-y-2 text-sm', 'border-t border-line pt-3.5' => $issued])>
                    <div class="flex justify-between"><dt class="text-ink-2">Subtotal</dt><dd class="tabular-nums">{{ rupiah($inv->subtotal) }}</dd></div>
                    @if ($inv->discount)<div class="flex justify-between"><dt class="text-ink-2">Diskon</dt><dd class="tabular-nums">−{{ rupiah($inv->discount) }}</dd></div>@endif
                    <div class="flex justify-between font-semibold"><dt>Total</dt><dd class="tabular-nums">{{ rupiah($inv->total) }}</dd></div>
                    @if ($issued)<div class="flex justify-between"><dt class="text-ink-2">Sudah dibayar</dt><dd class="tabular-nums">{{ rupiah($inv->paid_amount) }}</dd></div>@endif
                    @can('view-margin')<div class="flex justify-between border-t border-line pt-2"><dt class="text-ink-2">Laba kotor</dt><dd class="tabular-nums">{{ rupiah($inv->total - $inv->total_cost) }} ({{ persen(margin_persen($inv->total, $inv->total_cost)) }})</dd></div>@endcan
                </dl>
            </x-section>
            <x-section title="Pelanggan">
                <x-facts :items="['Nama' => $inv->customer->name, 'Telepon' => $inv->customer->phone, 'Salesperson' => $inv->salesperson?->name, 'Cabang' => App\Modules\Core\Support\BranchContext::multi() ? $inv->branch->name : false]" />
                <p class="mt-4 text-sm"><span class="text-ink-2">Alamat</span><br><span class="font-medium">{{ $inv->customer->address }}</span></p>
                @if ($inv->note)<p class="mt-4 border-t border-line pt-3.5 text-sm"><span class="text-ink-2">Catatan</span><br>{{ $inv->note }}</p>@endif
                <p class="mt-4 text-xs text-ink-2">Dibuat oleh {{ $inv->creator->name }}</p>
            </x-section>
        </div>
    </div>
    @if ($canPay)<x-payment-modal id="bayar" :action="route('sales.pay', $inv->id)" :party="$inv->customer->name" :number="$inv->invoice_number" :balance="$left" />@endif
</x-app-layout>
