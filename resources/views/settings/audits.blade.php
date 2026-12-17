<x-app-layout title="Jejak audit">
    <x-page-header title="Jejak audit" description="Login, perubahan harga, pembayaran, dan akses yang ditolak." />
    <x-data-table :table="$table" search="Cari pengguna, objek, atau IP">
        @foreach ($table->rows as $a)
            <tr><td data-m="extra" class="whitespace-nowrap text-ink-2 tabular-nums">{{ waktu($a->created_at) }}</td><td data-m="title" class="font-medium">{{ $a->user_name }}</td><td data-m="badge"><x-badge :label="$actions[$a->action][0]" :variant="$actions[$a->action][1]" /></td><td data-m="meta" class="whitespace-nowrap">{{ $a->subject }}</td><td class="whitespace-nowrap tabular-nums">@if ($a->old_values)<span class="text-ink-2">{{ $a->old_values }} ke</span> @endif{{ $a->new_values ?? '–' }}</td><td class="text-ink-2 max-lg:hidden">{{ $a->ip_address }}</td></tr>
        @endforeach
    </x-data-table>
</x-app-layout>
