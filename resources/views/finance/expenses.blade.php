<x-app-layout title="Pengeluaran">
    <x-page-header title="Pengeluaran" description="Beban operasional yang mengurangi laba bersih."><x-slot:actions><x-button variant="primary" icon="plus" data-drawer :href="route('expenses.form')">Catat pengeluaran</x-button></x-slot:actions></x-page-header>
    <x-stats><x-stat solid icon="banknote" label="Total bulan ini" :value="rupiah($month->expense)" />@foreach ($month->expenses as $category => $amount)<x-stat :label="$category" :value="rupiah($amount)" />@endforeach</x-stats>
    <x-data-table :table="$table" search="Cari keterangan" empty-title="Belum ada pengeluaran">
        <x-slot:summary>Total hasil filter <span class="font-medium text-ink tabular-nums">{{ rupiah($table->all->sum('amount')) }}</span></x-slot:summary>
        @foreach ($table->rows as $e)
            <tr><td data-m="extra" class="whitespace-nowrap">{{ tanggal($e->expense_date, 'j M Y') }}</td><td data-m="title"><a data-drawer href="{{ route('expenses.form', $e->id) }}" class="font-medium hover:underline">{{ $e->description }}</a></td><td data-m="meta">{{ $e->category }}</td>@if (App\Modules\Core\Support\BranchContext::multi())<td class="max-lg:hidden">{{ $e->branch->name }}</td>@endif<td data-m="value" class="num font-medium">{{ rupiah($e->amount) }}</td>
                <td class="num"><x-row-menu :id="'exp-'.$e->id" :label="'Aksi '.$e->description"><a class="menu-item" data-drawer href="{{ route('expenses.form', $e->id) }}"><x-icon name="pencil" />Ubah</a><x-confirm-button :action="route('expenses.delete', $e->id)" menu danger icon="trash-2" title="Hapus pengeluaran ini?" :text="$e->description.', '.rupiah($e->amount).'. Laba bersih akan dihitung ulang.'" ok="Hapus">Hapus</x-confirm-button></x-row-menu></td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
