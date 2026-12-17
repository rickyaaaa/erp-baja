{{-- Field pembayaran yang sama untuk piutang dan utang --}}
@props(['id', 'balance'])
<x-currency label="Jumlah dibayar" name="amount" :id="$id.'-amount'" :value="$balance" :max="$balance" hint="Boleh sebagian untuk cicilan." />
<x-input label="Tanggal" name="payment_date" :id="$id.'-date'" type="date" :value="today()->format('Y-m-d')" :max="today()->format('Y-m-d')" />
<x-select label="Metode" name="method" :id="$id.'-method'" :options="['transfer' => 'Transfer', 'cash' => 'Tunai']" />
<x-input label="Nomor referensi" name="reference_number" :id="$id.'-ref'" optional />
