<?php

namespace App\Modules\Delivery\Http;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Reporting\Services\Metrics;
use Illuminate\Support\Facades\DB;

class DeliveryController
{
    public const COPIES = ['Kepala Kantor', 'Kepala Gudang', 'Sopir', 'Customer'];

    public static function table(string $name = 'pengiriman'): Table
    {
        return Table::make(Store::deliveries(), $name)
            ->columns([
                ['Surat jalan', 'delivery_number'], ['Tanggal kirim', 'delivery_date', 'sort' => true], ['Penerima', 'recipient_name', 'sort' => true], ['Invoice', 'invoice.invoice_number', 'class' => 'max-lg:hidden'],
                ['Sopir', 'driver_name', 'class' => 'max-lg:hidden'], ['Kendaraan', 'vehicle_number', 'csv' => true], ['Dicetak', 'printed_count', 'class' => 'num max-xl:hidden'],
                ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]], [''],
            ])
            ->search('delivery_number', 'recipient_name', 'invoice.invoice_number', 'driver_name', 'vehicle_number')
            ->filter('status', 'Status', Status::options('draft', 'dikirim', 'diterima') + ['tertunda' => 'Tertunda'], fn ($r, $v) => $v === 'tertunda' ? $r->status === 'dikirim' && $r->delivery_date < today() : $r->status === $v)
            ->dates('delivery_date')->sortBy('delivery_date', 'desc')->build();
    }

    public function index()
    {
        $all = Store::deliveries();

        return view('delivery.index', [
            'table' => self::table(), 'drafts' => $all->where('status', 'draft')->count(), 'onTheWay' => $all->where('status', 'dikirim')->count(), 'late' => Metrics::lateDeliveries()->count(),
            'received' => $all->filter(fn ($d) => $d->status === 'diterima' && $d->delivery_date >= today()->startOfMonth())->count(),
        ]);
    }

    public function create()
    {
        $ready = Store::invoices()->filter(fn ($i) => ! $i->delivery && ! in_array($i->status, ['draft', 'batal']));
        $selected = (int) request('invoice');

        return view('delivery.create', [
            'selected' => $ready->has($selected) ? $selected : null,
            'invoices' => $ready->filter(fn ($i, $id) => $id === $selected || $i->invoice_date >= today()->subMonths(2))->map(fn ($i) => [
                'id' => $i->id, 'label' => $i->invoice_number, 'short' => $i->customer->name, 'hint' => $i->customer->name.' · '.tanggal($i->invoice_date), 'aside' => count($i->items).' item',
                'recipient' => $i->customer->name, 'address' => $i->customer->address,
                'items' => array_map(fn ($x) => ['name' => $x->variant->product->name, 'spec' => Store::spec($x->variant), 'thickness' => $x->variant->thickness, 'qty' => $x->qty, 'unit' => $x->variant->unit], $i->items),
            ])->values()->all(),
            // Sopir dan kendaraan terakhir yang pernah dipakai
            'drivers' => collect(Store::data()->deliveries)->take(200)->reverse()->pluck('vehicle_number', 'driver_name')->all(),
        ]);
    }

    private function find(int $id): object
    {
        return Store::deliveries()->get($id) ?? abort(404);
    }

    public function show(int $id)
    {
        return view('delivery.show', ['dn' => $this->find($id)]);
    }

    public function print(int $id)
    {
        $dn = $this->find($id);
        $mode = request('tata', count($dn->items) > 4 ? 'penuh' : 'ringkas') === 'penuh' ? 'penuh' : 'ringkas';

        return view('delivery.print', ['dn' => $dn, 'mode' => $mode, 'copies' => self::COPIES]);
    }

    public function store()
    {
        $in = Input::validate([
            'sales_invoice_id' => ['required', 'integer'], 'delivery_date' => ['required', 'date_format:Y-m-d'], 'recipient_name' => ['required', 'string', 'max:255'], 'address' => ['required', 'string', 'max:1000'],
            'driver_name' => ['required', 'string', 'max:255'], 'vehicle_number' => ['required', 'string', 'max:30'], 'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $id = DeliveryService::create(Store::invoices()->get((int) $in['sales_invoice_id']) ?? abort(404), $in);

        return Reply::ok('Surat jalan '.Store::data()->deliveries[$id]->delivery_number.' dibuat. Cetak lalu tandai dikirim.', route('deliveries.show', $id));
    }

    public function send(int $id)
    {
        $dn = $this->find($id);
        DeliveryService::advance($id, 'draft', 'dikirim');

        return Reply::ok("$dn->delivery_number ditandai dikirim.");
    }

    public function received(int $id)
    {
        $dn = $this->find($id);
        DeliveryService::advance($id, 'dikirim', 'diterima');

        return Reply::ok("$dn->delivery_number ditandai diterima.");
    }

    /** Jejak cetak, dicatat saat tombol cetak ditekan. */
    public function printed(int $id)
    {
        $this->find($id);
        DB::table('delivery_notes')->where('id', $id)->increment('printed_count');
        Store::flush();

        return response()->noContent();
    }
}
