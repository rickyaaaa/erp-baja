<?php

namespace App\Modules\Purchasing\Http;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use App\Modules\Purchasing\Services\PurchaseService;
use App\Modules\Reporting\Services\Metrics;

class PurchaseController
{
    public function index()
    {
        $price = auth()->user()->can('purchases.price');
        $table = Table::make(Store::purchases(), 'pembelian')
            ->columns([
                ['Pembelian', 'po_number'], ['Tanggal pesan', 'order_date', 'sort' => true], ['Supplier', 'supplier.name', 'sort' => true],
                ['Diterima', 'received_date', 'class' => 'max-2xl:hidden'], ['Barang', null, 'class' => 'max-2xl:hidden'],
                $price ? ['Total', 'total', 'sort' => true, 'class' => 'num'] : null,
                ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]], [''],
            ])
            ->search('po_number', 'supplier.name')
            ->filter('status', 'Status', Status::options('draft', 'dikirim', 'diterima_sebagian', 'diterima', 'dibatalkan') + ['menunggu' => 'Menunggu barang'], fn ($po, $v) => $v === 'menunggu' ? in_array($po->status, ['dikirim', 'diterima_sebagian'], true) : $po->status === $v)
            ->filter('supplier', 'Supplier', collect(Store::data()->suppliers)->pluck('name', 'id')->all(), 'supplier_id')
            ->dates('order_date')->sortBy('order_date', 'desc')->build();

        $all = Store::purchases();

        return view('purchases.index', compact('table', 'price') + [
            'waiting' => $all->whereIn('status', ['dikirim', 'diterima_sebagian']), 'drafts' => $all->where('status', 'draft')->count(),
            'month' => $all->filter(fn ($po) => $po->order_date >= today()->startOfMonth() && ! in_array($po->status, ['draft', 'dibatalkan'], true)), 'payables' => $price ? Metrics::payables() : null,
        ]);
    }

    public function create(?int $id = null)
    {
        $draft = $id ? $this->find($id) : null;
        abort_if($draft && $draft->status !== 'draft', 404);

        return view('purchases.create', [
            'draft' => $draft, 'branches' => Store::branchOptions(), 'branch' => $draft->branch_id ?? BranchContext::id(),
            'variants' => Store::variantOptions(withCost: true),
            'suppliers' => collect(Store::data()->suppliers)->where('is_active', true)->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'hint' => $s->contact_person.' · '.$s->phone, 'aside' => $s->payment_term_days.' hari', 'term' => $s->payment_term_days])->values()->all(),
        ]);
    }

    private function find(int $id): object
    {
        return Store::purchases()->get($id) ?? abort(404);
    }

    public function show(int $id)
    {
        return view('purchases.show', ['po' => $this->find($id), 'price' => auth()->user()->can('purchases.price')]);
    }

    public function receive(int $id)
    {
        $po = $this->find($id);
        abort_unless(in_array($po->status, ['dikirim', 'diterima_sebagian']), 404);

        return view('purchases.receive', compact('po'));
    }

    public function store(?int $id = null)
    {
        if ($id) {
            $this->find($id);
        }
        $in = Input::validate([
            'supplier_id' => ['required', 'integer'], 'order_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'term' => ['required', 'integer', 'min:0', 'max:365'], 'note' => ['nullable', 'string', 'max:1000'], 'discount' => ['integer', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:200'], 'items.*.variant_id' => ['required', 'integer'], 'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'], 'items.*.unit_price' => ['required', 'numeric', 'gt:0'], 'items.*.discount' => ['required', 'numeric', 'min:0'],
        ], ['discount'], ['items']);
        $draft = request('then') === 'draft';
        $id = PurchaseService::save($in + ['branch_id' => BranchContext::forWrite()], $draft ? 'draft' : 'dikirim', $id);
        $number = Store::data()->purchases[$id]->po_number;

        return Reply::ok($draft ? "Draft $number tersimpan." : "Pesanan $number tersimpan. Stok bertambah saat barang diterima.", route('purchases.show', $id));
    }

    public function order(int $id)
    {
        $po = $this->find($id);
        PurchaseService::setStatus($id, ['draft'], 'dikirim');

        return Reply::ok("$po->po_number menunggu barang datang.");
    }

    public function cancel(int $id)
    {
        $po = $this->find($id);
        PurchaseService::setStatus($id, ['draft', 'dikirim'], 'dibatalkan');

        return Reply::ok("$po->po_number dibatalkan.");
    }

    public function storeReceipt(int $id)
    {
        $po = $this->find($id);
        $in = Input::validate(['received_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'supplier_note' => ['nullable', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:150'], 'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'numeric', 'min:0']]);
        $status = PurchaseService::receive($id, $in['qty'], $in['received_date'], implode(', ', array_filter([$in['supplier_note'] ?? null ? 'SJ '.$in['supplier_note'] : null, $in['note'] ?? null])) ?: null);

        return Reply::ok("Barang $po->po_number ".($status === 'diterima' ? 'diterima lengkap' : 'diterima sebagian').'. Stok dan utang sudah diperbarui.', route('purchases.show', $id));
    }
}
