<?php

namespace App\Modules\Finance\Http;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Period;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use App\Modules\Purchasing\Services\PurchaseService;
use App\Modules\Reporting\Services\Metrics;
use App\Modules\Sales\Http\SalesController;
use Illuminate\Support\Facades\DB;

class FinanceController
{
    public const EXPENSE_CATEGORIES = ['Gaji', 'Sewa', 'Listrik & Air', 'Transport', 'Lain-lain'];

    public function receivables()
    {
        $balance = fn ($i) => $i->total - $i->paid_amount;
        $open = Metrics::receivables();
        $rows = $open->rows->each(fn ($i) => $i->balance = $balance($i));
        $table = Table::make($rows, 'piutang')
            ->columns([['Invoice', 'invoice_number'], ['Pelanggan', 'customer.name', 'sort' => true], ['Jatuh tempo', 'due_date', 'sort' => true], ['Total', 'total', 'class' => 'num max-lg:hidden'], ['Dibayar', 'paid_amount', 'csv' => true], ['Sisa', 'balance', 'sort' => true, 'class' => 'num'], ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]], ['']])
            ->search('invoice_number', 'customer.name')
            ->filter('umur', 'Umur', ['telat' => 'Semua lewat tempo'] + Metrics::AGING, fn ($r, $v) => $v === 'telat' ? $r->due_date < today() : Metrics::agingKey($r->due_date) === $v)
            ->filter('pelanggan', 'Pelanggan', collect(Store::data()->customers)->pluck('name', 'id')->all(), 'customer_id')
            ->sortBy('due_date')->build();

        return view('finance.receivables', ['table' => $table, 'open' => $open, 'aging' => Metrics::aging($rows, $balance)]);
    }

    public function payables()
    {
        $balance = fn ($p) => $p->total_amount - $p->paid_amount;
        $open = Metrics::payables();
        $rows = Store::payables()->each(fn ($p) => $p->balance = $balance($p));
        $table = Table::make(request('status') === 'paid' ? $rows : $open->rows, 'utang-supplier')
            ->columns([['Nomor utang', 'payable_number'], ['Supplier', 'supplier.name', 'sort' => true], ['Pembelian', 'purchase.po_number', 'csv' => true], ['Jatuh tempo', 'due_date', 'sort' => true], ['Total', 'total_amount', 'class' => 'num max-lg:hidden'], ['Sisa', 'balance', 'sort' => true, 'class' => 'num'], ['Status', 'status', 'export' => fn ($r) => Status::get($r->status)[0]]])
            ->search('payable_number', 'supplier.name', 'purchase.po_number')
            ->filter('status', 'Status', Status::options('unpaid', 'partial', 'paid'))
            ->filter('umur', 'Jatuh tempo', ['segera' => '≤ 7 hari dan lewat', 'telat' => 'Sudah lewat'], fn ($r, $v) => $r->due_date <= ($v === 'segera' ? today()->addDays(7) : today()->subDay()))
            ->filter('supplier', 'Supplier', collect(Store::data()->suppliers)->pluck('name', 'id')->all(), 'supplier_id')
            ->sortBy('due_date')->build();

        return view('finance.payables', ['table' => $table, 'open' => $open, 'aging' => Metrics::aging($open->rows, $balance)]);
    }

    public function payable(int $id)
    {
        return view('finance.payable', ['p' => Store::payables()->get($id) ?? abort(404)]);
    }

    public function expenses()
    {
        $table = Table::make(Store::expenses(), 'pengeluaran')
            ->columns([['Tanggal', 'expense_date', 'sort' => true], ['Keterangan', 'description'], ['Kategori', 'category', 'sort' => true], BranchContext::multi() ? ['Cabang', 'branch.name', 'class' => 'max-lg:hidden'] : null, ['Jumlah', 'amount', 'sort' => true, 'class' => 'num'], ['']])
            ->search('description', 'category')->filter('kategori', 'Kategori', array_combine(self::EXPENSE_CATEGORIES, self::EXPENSE_CATEGORIES), 'category')
            ->dates('expense_date')->sortBy('expense_date', 'desc')->build();

        return view('finance.expenses', ['table' => $table, 'month' => Metrics::profitLoss(Period::fromRequest())]);
    }

    public function expenseForm(?int $id = null)
    {
        return view('finance.expense-form', [
            'e' => $id ? (Store::expenses()->firstWhere('id', $id) ?? abort(404)) : null,
            'categories' => array_combine(self::EXPENSE_CATEGORIES, self::EXPENSE_CATEGORIES),
            'branches' => Store::branchOptions(), 'branch' => BranchContext::id() ?? 1,
        ]);
    }

    public function payPayable(int $id)
    {
        $p = Store::payables()->get($id) ?? abort(404);
        $left = PurchaseService::pay($id, Input::validate(SalesController::PAYMENT, ['amount']));

        return Reply::ok($left > 0 ? "Pembayaran $p->payable_number dicatat. Sisa ".rupiah($left).'.' : "Utang $p->payable_number lunas.");
    }

    public function saveExpense(?int $id = null)
    {
        $in = Input::validate(['amount' => ['required', 'integer', 'min:1'], 'category' => ['required', 'in:'.implode(',', self::EXPENSE_CATEGORIES)], 'description' => ['required', 'string', 'max:255'], 'expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']], ['amount']);
        $in['branch_id'] = BranchContext::forWrite();
        if ($id && ! isset(Store::data()->expenses[$id])) {
            abort(404);
        }
        Store::write(fn () => $id ? Ledger::update('expenses', $id, $in) : Ledger::insert('expenses', $in + ['created_by' => auth()->id()]));

        return Reply::ok($id ? 'Pengeluaran diperbarui.' : 'Pengeluaran '.rupiah($in['amount']).' dicatat.');
    }

    public function deleteExpense(int $id)
    {
        $e = Store::data()->expenses[$id] ?? abort(404);
        Store::write(fn () => DB::table('expenses')->where('id', $id)->delete());

        return Reply::ok("Pengeluaran \"$e->description\" dihapus.");
    }
}
