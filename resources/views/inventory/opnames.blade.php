<x-app-layout title="Riwayat stok opname" :crumbs="['Stok' => route('stock.index')]">
    <x-page-header title="Riwayat stok opname" :description="auth()->user()->can('stock.approve') ? 'Periksa selisih hitung fisik, lalu setujui atau tolak.' : 'Stok baru berubah setelah owner menyetujui hasil hitung.'"><x-slot:actions><x-button variant="primary" icon="clipboard-check" :href="route('stock.opname')">Opname baru</x-button></x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nomor atau nama penghitung" empty-title="Belum ada stok opname">
        @foreach ($table->rows as $o)
            @php $minus = collect($o->items)->where('diff', '<', 0)->count(); $plus = count($o->items) - $minus; @endphp
            <tr>
                <td data-m="title" class="whitespace-nowrap"><a class="link" href="{{ route('opnames.show', $o->id) }}">{{ $o->opname_number }}</a></td>
                <td data-m="value" class="whitespace-nowrap">{{ tanggal($o->created_at, 'j M Y') }}</td>
                @if (App\Modules\Core\Support\BranchContext::multi())<td>{{ $o->branch->name }}</td>@endif
                <td data-m="meta" class="max-lg:hidden">{{ $o->creator->name }}</td>
                <td class="text-ink-2 max-lg:hidden">{{ count($o->items) }} varian · {{ collect([$minus ? $minus.' kurang' : null, $plus ? $plus.' lebih' : null])->filter()->implode(', ') }}</td>
                <td data-m="badge"><x-badge :status="'opname.'.$o->status" /></td>
            </tr>
        @endforeach
    </x-data-table>
</x-app-layout>
