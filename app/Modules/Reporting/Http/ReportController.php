<?php

namespace App\Modules\Reporting\Http;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Support\Period;
use App\Modules\Core\Support\Table;
use App\Modules\Delivery\Http\DeliveryController;
use App\Modules\Reporting\Services\Metrics;

class ReportController
{
    public function profit()
    {
        $period = Period::fromRequest();

        return view('reports.profit', ['period' => $period, 'pl' => Metrics::profitLoss($period), 'before' => Metrics::profitLoss($period->previous()), 'monthly' => Metrics::monthly()]);
    }

    public function sales()
    {
        $period = Period::fromRequest();
        $groups = ['produk' => 'Per produk', 'karyawan' => 'Per karyawan', 'pelanggan' => 'Per pelanggan', 'hari' => 'Per hari'];
        $by = array_key_exists(request('per_', 'produk'), $groups) ? request('per_', 'produk') : 'produk';
        $invoices = Metrics::booked($period);
        $profit = auth()->user()->can('view-margin');

        if ($by === 'produk') {
            $rows = $invoices->flatMap(fn ($i) => $i->items)->groupBy('variant_id')->map(fn ($g) => (object) [
                'label' => $g[0]->variant->product->name.' '.Store::spec($g[0]->variant), 'variant' => $g[0]->variant, 'qty' => $g->sum('qty'), 'total' => $g->sum('subtotal'),
                'gross' => $g->sum(fn ($x) => $x->subtotal - $x->qty * $x->cost_price_snapshot),
            ]);
        } else {
            $key = ['karyawan' => fn ($i) => $i->salesperson->name, 'pelanggan' => fn ($i) => $i->customer->name, 'hari' => fn ($i) => $i->invoice_date->format('Y-m-d')][$by];
            $rows = $invoices->groupBy($key)->map(fn ($g, $k) => (object) ['label' => $by === 'hari' ? tanggal($k, 'D, j M Y') : $k, 'date' => $k, 'variant' => null, 'qty' => $g->count(), 'total' => $g->sum('total'), 'gross' => $g->sum('total') - $g->sum('total_cost')]);
        }
        $sum = max(1, $rows->sum('total'));
        $rows->each(fn ($r) => $r->share = $r->total / $sum * 100);

        $table = Table::make($rows->values(), 'laporan-penjualan-'.$by)
            ->columns([[substr($groups[$by], 4) === 'hari' ? 'Tanggal' : ucfirst(substr($groups[$by], 4)), 'label'], [$by === 'produk' ? 'Jumlah terjual' : 'Invoice', 'qty', 'sort' => true, 'class' => 'num'], ['Penjualan', 'total', 'sort' => true, 'class' => 'num'], ['Porsi', 'share', 'class' => 'num', 'export' => fn ($r) => round($r->share, 2)], $profit ? ['Laba kotor', 'gross', 'sort' => true, 'class' => 'num'] : null, $profit ? ['Margin', null, 'class' => 'num max-lg:hidden'] : null])
            ->search('label')->sortBy(...$by === 'hari' ? ['date', 'desc'] : ['total', 'desc'])->build();

        return view('reports.sales', compact('period', 'groups', 'by', 'table', 'profit') + ['total' => $invoices->sum('total'), 'count' => $invoices->count()]);
    }

    public function stock()
    {
        $value = auth()->user()->can('view-cost-price');
        $since = today()->subDays(90);
        $sold = Store::movements()->where('type', 'out')->filter(fn ($m) => $m->occurred_at >= $since)->groupBy('variant_id')->map(fn ($g) => -$g->sum('qty'));
        $rows = Store::stocks()->groupBy('variant_id')->map(function ($g) use ($sold) {
            $v = $g[0]->variant;
            $qty = $g->sum('qty_on_hand');
            $perDay = ($sold[$v->id] ?? 0) / 90;

            return (object) ['variant' => $v, 'qty' => $qty, 'sold' => $sold[$v->id] ?? 0, 'days' => $perDay > 0 ? (int) round($qty / $perDay) : null, 'value' => $qty * $v->average_cost_price, 'category' => $v->product->category];
        });
        $table = Table::make($rows->values(), 'laporan-stok')
            ->columns([['Varian', 'variant.product.name', 'sort' => true, 'export' => fn ($r) => $r->variant->product->name.' '.Store::spec($r->variant)], ['Stok', 'qty', 'sort' => true, 'class' => 'num'], ['Terjual 90 hari', 'sold', 'sort' => true, 'class' => 'num'], ['Cukup untuk', 'days', 'sort' => true, 'class' => 'num'], $value ? ['Nilai stok', 'value', 'sort' => true, 'class' => 'num'] : null])
            ->search('variant.product.name', 'variant.sku', 'variant.size')->filter('kategori', 'Kategori', collect(Store::data()->categories)->pluck('name', 'id')->all(), 'category.id')
            ->sortBy('days')->build();

        return view('reports.stock', ['table' => $table, 'value' => $value, 'byCategory' => $value ? $rows->groupBy(fn ($r) => $r->category->name)->map->sum('value')->sortDesc() : null]);
    }

    public function deliveries()
    {
        return view('reports.deliveries', ['table' => DeliveryController::table('laporan-pengiriman')]);
    }

    public function aging()
    {
        $build = function ($rows, $party, $balance) {
            return $rows->groupBy(fn ($r) => $r->$party->id)->map(fn ($g) => (object) ['name' => $g->first()->$party->name, 'id' => $g->first()->$party->id, 'aging' => Metrics::aging($g, $balance), 'total' => $g->sum($balance)])->sortByDesc('total')->values();
        };

        return view('reports.aging', [
            'receivables' => $build(Metrics::receivables()->rows, 'customer', fn ($i) => $i->total - $i->paid_amount),
            'payables' => $build(Metrics::payables()->rows, 'supplier', fn ($p) => $p->total_amount - $p->paid_amount),
        ]);
    }

    public function commissions()
    {
        $months = collect(range(5, 0))->map(fn ($i) => today()->startOfMonth()->subMonths($i)->format('Y-m'));
        $all = Store::commissions()->whereIn('period', $months->all());

        return view('reports.commissions', [
            'months' => $months, 'rows' => $all->groupBy('employee_id')->map(fn ($g) => (object) ['employee' => $g->first()->employee, 'months' => $g->groupBy('period')->map->sum('commission_amount'), 'total' => $g->sum('commission_amount'), 'unpaid' => $g->where('status', '!=', 'paid')->sum('commission_amount')])->sortByDesc('total')->values(),
        ]);
    }

    public function branches()
    {
        $period = Period::fromRequest();
        $rows = collect(Store::data()->branches)->map(fn ($b) => (object) ['branch' => $b, 'pl' => Metrics::profitLoss($period, $b->id), 'stock' => Metrics::inventoryValue($b->id)])->sortByDesc(fn ($r) => $r->pl->revenue)->values();

        return view('reports.branches', ['period' => $period, 'rows' => $rows]);
    }
}
