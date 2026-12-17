@php $manage = auth()->user()->can('commissions.manage'); $mine = auth()->user()->role === 'sales'; @endphp
<x-app-layout title="Komisi">
    <x-page-header title="Komisi" :description="$mine ? 'Komisi dari invoice yang Anda buat.' : 'Dihitung otomatis dari setiap invoice berdasarkan salesperson.'"><x-slot:actions>
        <form method="get" x-data><select name="periode" class="input w-auto" aria-label="Periode komisi" @change="$root.submit()">@foreach ($periods as $key => $text)<option value="{{ $key }}" @selected($key === $period)>{{ $text }}</option>@endforeach</select></form>
    </x-slot:actions></x-page-header>
    @if ($mine)
        <x-stats>@foreach ($people as $p)<x-stat solid icon="percent" label="Komisi saya" :value="rupiah($p->amount)">{{ $p->count }} invoice</x-stat><x-stat icon="receipt-text" label="Nilai penjualan" :value="rupiah($p->sales)" /><x-stat icon="circle-check" label="Status" :value="App\Modules\Core\Support\Status::get('komisi.'.$p->status)[0]" />@endforeach</x-stats>
    @else
        <x-section :title="'Rekap '.$periods[$period]" :description="$manage ? 'Setujui komisi, lalu tandai dibayar setelah uangnya diserahkan.' : null" flush>
            <div class="overflow-x-auto max-md:border-t max-md:border-line"><table class="dt dt-cards"><thead><tr><th>Karyawan</th><th class="num max-md:hidden">Invoice</th><th class="num max-md:hidden">Nilai penjualan</th><th class="num">Komisi</th><th>Status</th>@if ($manage)<th><span class="sr-only">Aksi</span></th>@endif</tr></thead><tbody>
                @foreach ($people as $p)
                    <tr><td data-m="title" class="font-medium">{{ $p->employee->name }}@if (App\Modules\Core\Support\BranchContext::multi())<span class="sub">{{ $p->employee->branch->name }}</span>@endif</td><td data-m="meta" class="num max-md:text-left">{{ $p->count }}<span class="md:hidden"> invoice</span></td><td class="num max-md:hidden">{{ rupiah($p->sales) }}</td><td data-m="value" class="num font-medium">{{ rupiah($p->amount) }}</td><td data-m="badge"><x-badge :status="'komisi.'.$p->status" /></td>
                        @if ($manage)<td data-m="action" class="num">
                            @if ($p->pending)<x-confirm-button :action="route('commissions.approve', [$p->employee->id, $period])" class="btn-sm" title="Setujui komisi?" :text="$p->employee->name.', '.rupiah($p->pending).' untuk '.$periods[$period].'.'" ok="Setujui">Setujui</x-confirm-button>
                            @elseif ($p->approved)<x-confirm-button :action="route('commissions.pay', [$p->employee->id, $period])" variant="primary" class="btn-sm" title="Tandai sudah dibayar?" :text="$p->employee->name.', '.rupiah($p->approved).'.'" ok="Tandai dibayar">Tandai dibayar</x-confirm-button>@endif
                        </td>@endif</tr>
                @endforeach
            </tbody></table></div>
        </x-section>
    @endif
    <x-data-table title="Rincian invoice" :table="$table" search="Cari invoice atau karyawan" empty-title="Belum ada komisi pada periode ini">
        @foreach ($table->rows as $c)
            <tr><td data-m="title" class="whitespace-nowrap"><a class="link" data-drawer href="{{ route('sales.panel', $c->invoice->id) }}">{{ $c->invoice->invoice_number }}</a></td><td data-m="extra" class="whitespace-nowrap">{{ tanggal($c->invoice->invoice_date, 'j M Y') }}</td><td data-m="meta">{{ $c->employee->name }}</td><td class="num max-lg:hidden">{{ rupiah($c->sale_amount) }}</td><td class="num max-lg:hidden">{{ persen($c->commission_rate, 2) }}</td><td data-m="value" class="num font-medium">{{ rupiah($c->commission_amount) }}</td><td data-m="badge"><x-badge :status="'komisi.'.$c->status" /></td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
