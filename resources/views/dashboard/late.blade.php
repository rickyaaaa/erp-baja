@if ($late->isEmpty())
    <x-empty-state icon="circle-check" title="Semua pengiriman sudah dikonfirmasi" />
@else
    <table class="dt"><thead><tr><th>Surat jalan</th><th class="max-sm:hidden">Penerima</th><th class="num">Dikirim</th></tr></thead><tbody>
        @foreach ($late->take(6) as $d)<tr><td class="whitespace-nowrap"><a class="link" href="{{ route('deliveries.show', $d->id) }}">{{ $d->delivery_number }}</a><span class="sub sm:hidden">{{ $d->recipient_name }}</span></td><td class="max-sm:hidden">{{ $d->recipient_name }}</td><td class="num">{{ tanggal($d->delivery_date, 'j M') }}<span class="sub text-warning!">{{ (int) $d->delivery_date->diffInDays(today()) }} hari lalu</span></td></tr>@endforeach
    </tbody></table>
@endif
