@if ($recent->isEmpty())
    <x-empty-state title="Belum ada penjualan" text="Invoice pertama akan muncul di sini." />
@else
<table class="dt"><thead><tr><th>Pelanggan</th><th class="num max-sm:pr-5!">Total</th><th class="max-sm:hidden">Status</th></tr></thead><tbody>
    @foreach ($recent as $inv)<tr><td><a class="font-medium hover:underline" href="{{ route('sales.show', $inv->id) }}">{{ $inv->customer->name }}</a><span class="sub">{{ $inv->invoice_number }}, {{ tanggal($inv->invoice_date, 'j M H:i') }}</span><span class="mt-1 block sm:hidden"><x-badge :status="$inv->status" /></span></td><td class="num font-medium max-sm:pr-5!">{{ rupiah($inv->total) }}</td><td class="max-sm:hidden"><x-badge :status="$inv->status" /></td></tr>@endforeach
</tbody></table>
@endif
