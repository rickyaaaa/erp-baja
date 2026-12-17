@foreach ($table->rows as $d)
    @php $late = $d->status === 'dikirim' && $d->delivery_date < today(); @endphp
    <tr>
        <td data-m="title" class="whitespace-nowrap"><a class="link" href="{{ route('deliveries.show', $d->id) }}">{{ $d->delivery_number }}</a></td>
        <td data-m="value" class="whitespace-nowrap">{{ tanggal($d->delivery_date, 'j M Y') }}@if ($late)<span class="sub text-warning!">{{ (int) $d->delivery_date->diffInDays(today()) }} hari lalu</span>@endif</td><td data-m="meta"><span class="md:font-medium">{{ $d->recipient_name }}</span></td>
        <td class="whitespace-nowrap max-lg:hidden"><a class="hover:underline" href="{{ route('sales.show', $d->invoice->id) }}">{{ $d->invoice->invoice_number }}</a></td>
        <td class="whitespace-nowrap max-lg:hidden">{{ $d->driver_name }}<span class="sub">{{ $d->vehicle_number }}</span></td><td class="num max-xl:hidden">{{ $d->printed_count ? $d->printed_count.'×' : '–' }}</td>
        <td data-m="badge"><x-badge :status="$d->status" /></td>
        <td class="num"><x-icon-button icon="printer" :label="'Cetak '.$d->delivery_number" :href="route('deliveries.print', $d->id)" class="-my-1" /></td>
    </tr>
@endforeach
