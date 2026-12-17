<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    /** Surat jalan selalu memuat seluruh barang invoice. */
    public static function create(object $invoice, array $in): int
    {
        return Store::write(function () use ($invoice, $in) {
            $inv = Ledger::lock('sales_invoices', $invoice->id);
            if (in_array($inv->status, ['draft', 'batal'], true) || DB::table('delivery_notes')->where('sales_invoice_id', $inv->id)->exists()) {
                Ledger::fail('Invoice ini sudah punya surat jalan atau belum terbit.', 'sales_invoice_id');
            }
            $id = Ledger::insert('delivery_notes', array_diff_key($in, ['sales_invoice_id' => 1]) + [
                'sales_invoice_id' => $inv->id, 'branch_id' => $inv->branch_id, 'delivery_number' => Ledger::number('SJ', $inv->branch_id, Carbon::parse($in['delivery_date'])), 'status' => 'draft', 'created_by' => auth()->id(),
            ]);
            foreach ($invoice->items as $i) {
                Ledger::insert('delivery_note_items', ['delivery_note_id' => $id, 'variant_id' => $i->variant_id, 'qty' => $i->qty]);
            }

            return $id;
        });
    }

    public static function advance(int $id, string $from, string $to): void
    {
        Store::write(function () use ($id, $from, $to) {
            if (Ledger::lock('delivery_notes', $id)->status !== $from) {
                Ledger::fail('Status surat jalan sudah berubah. Muat ulang halaman lalu coba lagi.');
            }
            Ledger::update('delivery_notes', $id, ['status' => $to]);
        });
    }
}
