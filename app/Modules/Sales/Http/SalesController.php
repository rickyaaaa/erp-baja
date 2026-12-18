<?php

namespace App\Modules\Sales\Http;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Period;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use App\Modules\Reporting\Services\Metrics;
use App\Modules\Sales\Services\SalesService;

class SalesController
{
    /** Aturan form pembayaran, dipakai juga oleh utang supplier. */
    public const PAYMENT = [
        'amount' => ['required', 'integer', 'min:1'], 'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        'method' => ['required', 'in:cash,transfer'], 'reference_number' => ['nullable', 'string', 'max:100'], 'note' => ['nullable', 'string', 'max:255'],
    ];

    public function index()
    {
        $table = Table::make(Store::invoices(), 'penjualan')
            ->columns([
                ['Invoice', 'invoice_number', 'csv' => true], ['Invoice', 'invoice_date', 'sort' => true, 'as' => 'Tanggal'], ['Pelanggan', 'customer.name', 'sort' => true],
                ['Salesperson', 'salesperson.name', 'csv' => true], ['Jatuh tempo', 'due_date', 'sort' => true, 'class' => 'max-lg:hidden'],
                ['Total', 'total', 'sort' => true, 'class' => 'num'], ['Dibayar', 'paid_amount', 'csv' => true], ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]], [''],
            ])
            ->search('invoice_number', 'customer.name', 'salesperson.name')
            ->filter('status', 'Status', Status::options('draft', 'terkirim', 'sebagian_dibayar', 'lunas', 'batal') + ['terbuka' => 'Belum lunas', 'telat' => 'Lewat jatuh tempo'], fn ($i, $v) => match ($v) {
                'terbuka' => Metrics::isOpen($i), 'telat' => Metrics::isOpen($i) && $i->due_date < today(), default => $i->status === $v
            })
            ->dates('invoice_date')->sortBy('invoice_date', 'desc')->build();

        $month = new Period('bulan-ini', today()->startOfMonth(), today()->endOfDay());

        return view('sales.index', ['table' => $table, 'month' => Metrics::booked($month), 'range' => $month->query(), 'open' => Metrics::receivables(), 'drafts' => Store::invoices()->where('status', 'draft')]);
    }

    public function create(?int $id = null)
    {
        $user = auth()->user();
        $draft = $id ? $this->find($id) : null;
        abort_if($draft && $draft->status !== 'draft', 404);

        return view('sales.create', [
            'draft' => $draft, 'branches' => Store::branchOptions(), 'branch' => $draft->branch_id ?? BranchContext::id(), 'customerId' => $draft->customer_id ?? (int) request('pelanggan') ?: null,
            'variants' => Store::variantOptions(withMargin: $user->can('view-margin')),
            'customers' => Store::customerOptions(),
            'salespeople' => collect(Store::data()->employees)->where('position', 'Sales')->where('is_active', true)->when($user->branch_id, fn ($c) => $c->where('branch_id', $user->branch_id))->pluck('name', 'id')->all(),
        ]);
    }

    private function find(int $id): object
    {
        return Store::invoices()->get($id) ?? abort(404);
    }

    public function show(int $id)
    {
        return view('sales.show', ['inv' => $this->find($id)]);
    }

    public function panel(int $id)
    {
        return view('sales.panel', ['inv' => $this->find($id)]);
    }

    public function print(int $id)
    {
        return view('sales.print', ['inv' => $this->find($id)]);
    }

    private function input(): array
    {
        $in = Input::validate([
            'customer_id' => ['required', 'integer'], 'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'term' => ['required', 'integer', 'min:0', 'max:365'],
            'salesperson_employee_id' => [auth()->user()->role === 'sales' ? 'nullable' : 'required', 'integer'], 'note' => ['nullable', 'string', 'max:1000'],
            'discount' => ['integer', 'min:0'], 'paid' => ['integer', 'min:0'], 'method' => ['nullable', 'in:cash,transfer'],
            'items' => ['required', 'array', 'min:1', 'max:200'], 'items.*.variant_id' => ['required', 'integer'], 'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'], 'items.*.discount' => ['required', 'numeric', 'min:0'],
        ], ['discount', 'paid'], ['items']);
        if (auth()->user()->role === 'sales') {
            $in['salesperson_employee_id'] = auth()->user()->employee_id ?? Ledger::fail('Akun Anda belum ditautkan ke data karyawan. Minta owner menautkannya di menu Pengguna.');
        }

        return $in + ['branch_id' => BranchContext::forWrite()];
    }

    public function store(?int $id = null)
    {
        if ($id) {
            $this->find($id);
        }
        $in = $this->input();
        $then = request('then');
        // Invoice, stok, komisi, dan pembayaran pertama tersimpan bersama atau tidak sama sekali
        $id = Store::write(function () use ($in, $id, $then) {
            $id = SalesService::save($in, $id);
            if ($then !== 'draft') {
                SalesService::issue($id, request()->boolean('margin_confirmed'));
                if ($in['paid'] > 0) {
                    SalesService::pay($id, ['amount' => $in['paid'], 'payment_date' => $in['invoice_date'], 'method' => $in['method'] ?? 'cash']);
                }
            }

            return $id;
        });
        $number = Store::data()->invoices[$id]->invoice_number;

        return $then === 'draft'
            ? Reply::ok("Draft $number tersimpan. Stok belum berkurang.", route('sales.show', $id))
            : Reply::ok("Invoice $number terbit. Stok sudah berkurang.", route($then === 'print' ? 'sales.print' : 'sales.show', $id));
    }

    public function issue(int $id)
    {
        $inv = $this->find($id);
        SalesService::issue($id, request()->boolean('margin_confirmed'));

        return Reply::ok("Invoice $inv->invoice_number terbit. Stok sudah berkurang.");
    }

    public function cancel(int $id)
    {
        $inv = $this->find($id);
        // Sales hanya boleh membatalkan draft miliknya
        abort_unless($inv->status === 'draft' || auth()->user()->can('sales.manage'), 403);
        SalesService::cancel($id);

        return Reply::ok("$inv->invoice_number dibatalkan.".($inv->status === 'draft' ? '' : ' Stok dikembalikan.'));
    }

    public function pay(int $id)
    {
        $inv = $this->find($id);
        $left = SalesService::pay($id, Input::validate(self::PAYMENT, ['amount']));

        return Reply::ok($left > 0 ? "Pembayaran $inv->invoice_number dicatat. Sisa ".rupiah($left).'.' : "Invoice $inv->invoice_number lunas.");
    }
}
