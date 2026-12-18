<?php

namespace App\Modules\Inventory\Http;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Reporting\Services\Metrics;

class InventoryController
{
    public function index()
    {
        $value = auth()->user()->can('view-cost-price');
        $allBranches = ! BranchContext::id();
        $table = Table::make(Store::stocks(), 'stok')
            ->columns([
                ['Varian', 'variant.product.name', 'sort' => true, 'export' => fn ($r) => $r->variant->product->name.' '.Store::spec($r->variant)], ['SKU', 'variant.sku', 'csv' => true],
                $allBranches ? ['Cabang', 'branch.name', 'sort' => true] : null,
                ['Stok', 'qty_on_hand', 'sort' => true, 'class' => 'num'], ['Satuan', 'variant.unit', 'csv' => true], ['Minimum', 'min_stock', 'class' => 'num max-lg:hidden'],
                $value ? ['Nilai stok', null, 'class' => 'num max-lg:hidden'] : null,
                ['Harga jual', 'variant.selling_price', 'class' => 'num max-xl:hidden'],
                ['Status', 'status', 'export' => fn ($r) => Status::get('stok.'.$r->status)[0]],
            ])
            ->search('variant.product.name', 'variant.sku', 'variant.size', 'variant.thickness', 'variant.barcode')
            ->filter('status', 'Status', ['menipis' => 'Menipis atau habis', 'aman' => 'Aman'], fn ($r, $v) => $v === 'aman' ? $r->status === 'aman' : $r->status !== 'aman')
            ->filter('kategori', 'Kategori', collect(Store::data()->categories)->pluck('name', 'id')->all(), 'variant.product.category_id')
            ->sortBy('variant.product.name')->build();

        $stocks = Store::stocks();

        return view('inventory.index', compact('table', 'value', 'allBranches') + [
            'counts' => $stocks->countBy('status'), 'worth' => $value ? Metrics::inventoryValue() : null, 'moving' => auth()->user()->can('stock.transfer') ? Store::transfers()->where('status', '!=', 'diterima')->count() : null,
        ]);
    }

    public function card(int $branch, int $variant)
    {
        $stock = Store::stocks()->first(fn ($s) => $s->branch_id === $branch && $s->variant_id === $variant) ?? abort(404);

        return view('inventory.card', [
            'stock' => $stock,
            'movements' => Store::movements()->where('branch_id', $branch)->where('variant_id', $variant)->take(40),
        ]);
    }

    public function opname()
    {
        $branch = BranchContext::id() ?? 1;

        $pending = collect(Store::data()->opnames)->where('branch_id', $branch)->where('status', 'pending');

        return view('inventory.opname', [
            'branch' => Store::data()->branches[$branch],
            'categories' => collect(Store::data()->categories)->pluck('name', 'id')->all(),
            'rows' => Store::stocks()->where('branch_id', $branch)->values(),
            'pending' => $pending->values(),
            // Varian yang masih menunggu keputusan tidak bisa dihitung ulang
            'locked' => $pending->flatMap(fn ($o) => collect($o->items)->mapWithKeys(fn ($i) => [$i->variant_id => $o->opname_number]))->all(),
        ]);
    }

    public function opnames()
    {
        $table = Table::make(Store::opnames(), 'opname')
            ->columns([
                ['Opname', 'opname_number'], ['Tanggal', 'created_at', 'sort' => true], BranchContext::multi() ? ['Cabang', 'branch.name'] : null,
                ['Dihitung oleh', 'creator.name', 'class' => 'max-lg:hidden'], ['Selisih', null, 'class' => 'max-lg:hidden'],
                ['Status', 'status', 'export' => fn ($r) => Status::get('opname.'.$r->status)[0]],
            ])
            ->search('opname_number', 'creator.name')->filter('status', 'Status', Status::options('opname.pending', 'opname.approved', 'opname.rejected'))
            ->dates('created_at')->sortBy('created_at', 'desc')->build();

        return view('inventory.opnames', compact('table'));
    }

    private function findOpname(int $id): object
    {
        return Store::opnames()->get($id) ?? abort(404);
    }

    public function opnameShow(int $id)
    {
        return view('inventory.opname-show', ['o' => $this->findOpname($id)]);
    }

    public function approveOpname(int $id)
    {
        $o = $this->findOpname($id);
        InventoryService::approveOpname($id);

        return Reply::ok("$o->opname_number disetujui. Stok ".count($o->items).' varian sudah disesuaikan.');
    }

    public function rejectOpname(int $id)
    {
        $o = $this->findOpname($id);
        $in = Input::validate(['rejection_reason' => ['required', 'string', 'max:255']]);
        InventoryService::rejectOpname($id, $in['rejection_reason']);

        return Reply::ok("$o->opname_number ditolak. Stok tidak berubah.");
    }

    public function transfers()
    {
        $table = Table::make(Store::transfers(), 'transfer')
            ->columns([['Transfer', 'transfer_number'], ['Tanggal', 'transfer_date', 'sort' => true], ['Dari', 'from.name'], ['Ke', 'to.name'], ['Barang', null, 'class' => 'max-lg:hidden'], ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]]])
            ->search('transfer_number', 'from.name', 'to.name')->filter('status', 'Status', Status::options('draft', 'dikirim', 'diterima'))
            ->dates('transfer_date')->sortBy('transfer_date', 'desc')->build();

        return view('inventory.transfers', compact('table'));
    }

    public function transferShow(int $id)
    {
        return view('inventory.transfer-show', ['t' => Store::transfers()->get($id) ?? abort(404)]);
    }

    public function transferCreate()
    {
        return view('inventory.transfer-create', [
            'branches' => Store::branchOptions(),
            'variants' => collect(Store::variantOptions())->map(fn ($o) => array_diff_key($o, ['price' => 1]))->all(), 'from' => BranchContext::id() ?? 1,
        ]);
    }

    public function storeOpname()
    {
        $in = Input::validate(['rows' => ['required', 'array', 'min:1'], 'rows.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'], 'rows.*.count' => ['required', 'numeric', 'min:0', 'max:1000000'], 'rows.*.reason' => ['nullable', 'string', 'max:100']], json: ['rows']);
        $id = InventoryService::submitOpname(BranchContext::forWrite(), $in['rows']);
        if (! $id) {
            return Reply::ok('Semua hitungan cocok dengan stok sistem. Tidak ada yang perlu disesuaikan.', route('stock.index'));
        }
        $o = Store::data()->opnames[$id];
        $n = count($o->items);

        return Reply::ok($o->status === 'approved' ? "$o->opname_number disetujui. Stok $n varian sudah disesuaikan." : "$o->opname_number dikirim ke owner. Stok $n varian berubah setelah disetujui.", route('opnames.show', $id));
    }

    public function storeTransfer()
    {
        $in = Input::validate([
            'from_branch_id' => ['required', 'integer', 'exists:branches,id'], 'to_branch_id' => ['required', 'integer', 'exists:branches,id', 'different:from_branch_id'], 'transfer_date' => ['required', 'date_format:Y-m-d'], 'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:100'], 'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'], 'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ], json: ['items']);
        $own = BranchContext::canSwitch() ? null : BranchContext::id();
        if ($own && ! in_array($own, [(int) $in['from_branch_id'], (int) $in['to_branch_id']], true)) {
            Ledger::fail('Transfer harus melibatkan cabang Anda.', 'from_branch_id');
        }
        $id = InventoryService::createTransfer($in);

        return Reply::ok('Transfer '.Store::data()->transfers[$id]->transfer_number.' tersimpan sebagai draft.', route('transfers.index'));
    }

    /** Pengirim mengirim, penerima mengonfirmasi; owner boleh keduanya. */
    public static function mayAdvance(object $t): bool
    {
        $own = BranchContext::canSwitch() ? null : BranchContext::id();

        return ! $own || $own === ['draft' => $t->from_branch_id, 'dikirim' => $t->to_branch_id, 'diterima' => 0][$t->status];
    }

    public function sendTransfer(int $id)
    {
        $t = Store::transfers()->get($id) ?? abort(404);
        abort_unless($t->status !== 'draft' || self::mayAdvance($t), 403);
        InventoryService::advance($t, 'dikirim');

        return Reply::ok("$t->transfer_number dikirim. Stok {$t->from->name} berkurang.", route('transfers.index'));
    }

    public function receiveTransfer(int $id)
    {
        $t = Store::transfers()->get($id) ?? abort(404);
        abort_unless($t->status !== 'dikirim' || self::mayAdvance($t), 403);
        InventoryService::advance($t, 'diterima');

        return Reply::ok("$t->transfer_number diterima. Stok {$t->to->name} bertambah.", route('transfers.index'));
    }

    public function deleteTransfer(int $id)
    {
        $t = Store::transfers()->get($id) ?? abort(404);
        InventoryService::deleteTransfer($id);

        return Reply::ok("Draft $t->transfer_number dihapus.", route('transfers.index'));
    }
}
