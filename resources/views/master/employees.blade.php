@php $manage = auth()->user()->can('employees.manage'); @endphp
<x-app-layout title="Karyawan">
    <x-page-header title="Karyawan" description="Data karyawan dan persentase komisinya."><x-slot:actions>@if ($manage)<x-button variant="primary" icon="plus" data-drawer :href="route('employees.form')">Karyawan baru</x-button>@endif</x-slot:actions></x-page-header>
    <x-data-table :table="$table" search="Cari nama, jabatan, atau telepon">
        @foreach ($table->rows as $e)<tr><td data-m="title">@if ($manage)<a class="link" data-drawer href="{{ route('employees.form', $e->id) }}">{{ $e->name }}</a>@else<span class="font-medium">{{ $e->name }}</span>@endif</td><td data-m="meta">{{ $e->position }}</td>@if (App\Modules\Core\Support\BranchContext::multi())<td data-m="extra">{{ $e->branch->name }}</td>@endif<td class="whitespace-nowrap max-lg:hidden">{{ $e->phone }}</td><td data-m="value" class="num">{{ $e->commission_rate ? persen($e->commission_rate, 2) : '–' }}</td><td class="max-lg:hidden">{{ tanggal($e->joined_at, 'M Y') }}</td><td class="text-ink-2 max-lg:hidden">{{ $e->user_id ? 'Tertaut' : 'Belum ada' }}</td></tr>@endforeach
    </x-data-table>
</x-app-layout>
