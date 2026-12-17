<x-panel :title="$e ? 'Ubah pengeluaran' : 'Catat pengeluaran'" :action="route('expenses.save', $e?->id)">
    <x-currency label="Jumlah" name="amount" :value="$e?->amount" wrap="sm:col-span-2" />
    <x-select label="Kategori" name="category" :options="$categories" :value="$e?->category" placeholder="Pilih kategori" /><x-input label="Tanggal" name="expense_date" type="date" :value="($e?->expense_date ?? today())->format('Y-m-d')" :max="today()->format('Y-m-d')" />
    <x-input label="Keterangan" name="description" :value="$e?->description" wrap="sm:col-span-2" /><x-branch-select :options="$branches" :value="$e?->branch_id ?? $branch" wrap="sm:col-span-2" />
</x-panel>
