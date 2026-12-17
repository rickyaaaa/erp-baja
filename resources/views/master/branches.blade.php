<x-app-layout title="Cabang">
    <x-page-header title="Cabang" description="Setiap transaksi, stok, dan pengguna terikat ke satu cabang."><x-slot:actions><x-button variant="primary" icon="plus" data-drawer :href="route('branches.form')">Cabang baru</x-button></x-slot:actions></x-page-header>
    <div class="card card-flush overflow-x-auto"><table class="dt dt-cards"><thead><tr><th>Cabang</th><th>Kode</th><th>Alamat</th><th>Telepon</th><th class="num">Karyawan</th><th class="num">Pengguna</th><th>Status</th></tr></thead><tbody>
        @foreach ($branches as $b)<tr><td data-m="title"><a class="link" data-drawer href="{{ route('branches.form', $b->id) }}">{{ $b->name }}</a></td><td data-m="value">{{ $b->code }}</td><td data-m="meta">{{ $b->address }}</td><td class="whitespace-nowrap">{{ $b->phone }}</td><td class="num">{{ $employees[$b->id] ?? 0 }}</td><td class="num">{{ $users[$b->id] ?? 0 }}</td><td data-m="badge"><x-badge :status="$b->is_active ? 'aktif' : 'nonaktif'" /></td></tr>@endforeach
    </tbody></table></div>
    <p class="text-sm text-ink-2">Bandingkan kinerja antar cabang di <a class="link" href="{{ route('reports.branches') }}">Laporan konsolidasi</a>.</p>
</x-app-layout>
