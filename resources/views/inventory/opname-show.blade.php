@php
    $user = auth()->user(); $cost = $user->can('view-cost-price'); $decide = $o->status === 'pending' && $user->can('stock.approve');
    $value = collect($o->items)->sum(fn ($i) => $i->diff * $i->variant->average_cost_price);
    $current = App\Modules\Core\Data\Store::data()->stock[$o->branch_id] ?? [];
@endphp
<x-app-layout :title="$o->opname_number" :crumbs="['Stok' => route('stock.index'), 'Riwayat opname' => route('opnames.index')]">
    <x-page-header :title="$o->opname_number" :description="(App\Modules\Core\Support\BranchContext::multi() ? $o->branch->name.' · ' : '').'Dihitung '.tanggal($o->created_at, 'j F Y, H:i').' oleh '.$o->creator->name">
        <x-slot:badge><x-badge :status="'opname.'.$o->status" /></x-slot:badge>
        @if ($decide)
            <x-slot:actions>
                <x-button variant="ghost" icon="x" data-open="tolak">Tolak</x-button>
                <x-confirm-button :action="route('opnames.approve', $o->id)" variant="primary" icon="check" title="Setujui stok opname ini?" :text="'Stok '.count($o->items).' varian langsung disesuaikan sesuai selisih hitung.'" ok="Setujui">Setujui dan sesuaikan stok</x-confirm-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($o->status === 'pending')
        <x-alert variant="warning" title="Stok belum berubah">{{ $user->can('stock.approve') ? 'Selisih di bawah baru diterapkan ke stok setelah Anda setujui. Penjualan dan penerimaan setelah jam hitung tetap terhitung.' : 'Menunggu owner menyetujui. Stok belum berubah sampai saat itu.' }}</x-alert>
    @elseif ($o->status === 'rejected')
        <x-alert variant="danger" title="Ditolak oleh {{ $o->decider?->name }}">{{ $o->rejection_reason }}. Stok tidak berubah; hitung ulang lalu ajukan opname baru bila perlu.</x-alert>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-section title="Selisih hitung" :description="count($o->items).' varian berbeda dari stok sistem'" flush>
            <div class="max-md:border-t max-md:border-line md:overflow-x-auto"><table class="dt dt-cards"><thead><tr><th>Produk</th><th class="num">Sistem → hitung</th><th class="num">Selisih</th>@if ($cost)<th class="num">Nilai</th>@endif<th>Alasan</th></tr></thead><tbody>
                @foreach ($o->items as $i)
                    <tr>
                        <td data-m="title"><x-variant :variant="$i->variant" />@if ($o->status === 'pending')<span class="sub">Stok sekarang {{ angka($current[$i->variant_id] ?? 0) }} {{ $i->variant->unit }}</span>@endif</td>
                        <td class="num whitespace-nowrap">{{ angka($i->system_qty) }} → {{ angka($i->counted_qty) }}</td>
                        <td data-m="value" @class(['num font-medium', 'text-danger' => $i->diff < 0, 'text-success' => $i->diff > 0])>{{ $i->diff > 0 ? '+' : '−' }}{{ angka(abs($i->diff)) }} <span class="font-normal text-ink-2">{{ $i->variant->unit }}</span></td>
                        @if ($cost)<td class="num">{{ $i->diff < 0 ? '−' : '' }}{{ rupiah(abs($i->diff * $i->variant->average_cost_price)) }}</td>@endif
                        <td data-m="meta">{{ $i->reason }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
        </x-section>
        <div class="page max-xl:order-first">
            @if ($cost && $o->status !== 'rejected')
                <x-section title="Dampak ke persediaan">
                    <p class="text-sm text-ink-2">{{ $o->status === 'pending' ? 'Bila disetujui, nilai persediaan '.($value < 0 ? 'berkurang' : 'bertambah') : ($value < 0 ? 'Nilai persediaan berkurang' : 'Nilai persediaan bertambah') }}</p>
                    <p @class(['text-3xl font-semibold tracking-[-0.02em] tabular-nums', 'text-danger' => $value < 0])>{{ $value < 0 ? '−' : '' }}{{ rupiah(abs($value)) }}</p>
                    <p class="mt-1.5 text-xs text-ink-2">Dari harga beli rata-rata saat ini</p>
                </x-section>
            @endif
            <x-section title="Keterangan">
                <x-facts :items="['Dihitung oleh' => $o->creator->name, 'Tanggal hitung' => tanggal($o->created_at, 'j M Y, H:i'), 'Diputuskan oleh' => $o->decider?->name ?? 'Belum', 'Tanggal keputusan' => $o->decided_at ? tanggal($o->decided_at, 'j M Y, H:i') : 'Belum']" />
            </x-section>
        </div>
    </div>

    @if ($decide)
        <x-modal id="tolak" title="Tolak stok opname" :description="$o->opname_number.'. Stok tidak berubah.'">
            <x-modal-form :action="route('opnames.reject', $o->id)" submit="Tolak opname"><x-textarea label="Alasan" name="rejection_reason" rows="3" maxlength="255" placeholder="Contoh: hitung ulang rak plat 3 mm, angkanya meragukan" wrap="sm:col-span-2" /></x-modal-form>
        </x-modal>
    @endif
</x-app-layout>
