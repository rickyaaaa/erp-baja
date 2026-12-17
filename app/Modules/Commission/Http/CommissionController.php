<?php

namespace App\Modules\Commission\Http;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\Status;
use App\Modules\Core\Support\Table;
use Illuminate\Support\Facades\DB;

class CommissionController
{
    public function __invoke()
    {
        $all = Store::commissions();
        $periods = $all->pluck('period')->unique()->sortDesc()->mapWithKeys(fn ($p) => [$p => tanggal($p.'-01', 'F Y')])->all();
        $period = array_key_exists(request('periode'), $periods) ? request('periode') : (array_key_first($periods) ?? now()->format('Y-m'));
        $current = $all->where('period', $period);

        $table = Table::make($current, 'komisi-'.$period)
            ->columns([['Invoice', 'invoice.invoice_number'], ['Tanggal', 'invoice.invoice_date', 'sort' => true], ['Karyawan', 'employee.name', 'sort' => true], ['Nilai penjualan', 'sale_amount', 'sort' => true, 'class' => 'num max-lg:hidden'], ['Persentase', 'commission_rate', 'class' => 'num max-lg:hidden'], ['Komisi', 'commission_amount', 'sort' => true, 'class' => 'num'], ['Status', 'status', 'export' => fn ($r) => Status::get('komisi.'.$r->status)[0]]])
            ->search('invoice.invoice_number', 'employee.name')->filter('status', 'Status', Status::options('komisi.pending', 'komisi.approved', 'komisi.paid'))
            ->sortBy('invoice.invoice_date', 'desc')->build();

        return view('finance.commissions', [
            'table' => $table, 'periods' => $periods, 'period' => $period,
            'people' => $current->groupBy('employee_id')->map(fn ($g) => (object) ['employee' => $g->first()->employee, 'count' => $g->count(), 'sales' => $g->sum('sale_amount'), 'amount' => $g->sum('commission_amount'), 'pending' => $g->where('status', 'pending')->sum('commission_amount'), 'approved' => $g->where('status', 'approved')->sum('commission_amount'),
                'status' => collect(['pending', 'approved', 'paid'])->first(fn ($s) => $g->contains('status', $s))])->sortByDesc('amount')->values(),
        ]);
    }

    public function approve(int $employee, string $period)
    {
        return $this->advance($employee, $period, 'pending', ['status' => 'approved', 'approved_at' => now()], 'disetujui');
    }

    public function pay(int $employee, string $period)
    {
        return $this->advance($employee, $period, 'approved', ['status' => 'paid', 'paid_at' => now()], 'ditandai sudah dibayar');
    }

    private function advance(int $employee, string $period, string $from, array $to, string $verb)
    {
        $ids = Store::commissions()->where('employee_id', $employee)->where('period', $period)->where('status', $from)->pluck('id');
        abort_if($ids->isEmpty(), 404);
        Store::write(fn () => DB::table('commission_records')->whereIn('id', $ids)->update($to + ['updated_at' => now()]));

        return Reply::ok('Komisi '.Store::data()->employees[$employee]->name.' '.tanggal($period.'-01', 'F Y').' '.$verb.'.');
    }
}
