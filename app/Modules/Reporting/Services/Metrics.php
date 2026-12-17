<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Satu-satunya tempat rumus dashboard & laporan (PRD bagian 10). */
class Metrics
{
    /** Kelompok umur utang dan piutang. */
    public const AGING = ['current' => 'Belum jatuh tempo', '1-30' => '1–30 hari', '31-60' => '31–60 hari', '61-90' => '61–90 hari', '90+' => '> 90 hari'];

    public static function isOpen(object $invoice): bool
    {
        return in_array($invoice->status, ['terkirim', 'sebagian_dibayar'], true);
    }

    public static function booked(Period $p, ?int $branchId = null): Collection
    {
        return Store::invoices()
            ->whereNotIn('status', ['draft', 'batal'])
            ->when($branchId, fn ($c) => $c->where('branch_id', $branchId))
            ->filter(fn ($i) => $i->invoice_date >= $p->from && $i->invoice_date <= $p->to);
    }

    public static function profitLoss(Period $p, ?int $branchId = null): object
    {
        $invoices = self::booked($p, $branchId);
        $expenses = Store::expenses()
            ->when($branchId, fn ($c) => $c->where('branch_id', $branchId))
            ->filter(fn ($e) => $e->expense_date >= $p->from && $e->expense_date <= $p->to);
        $revenue = $invoices->sum('total');
        $cogs = $invoices->sum('total_cost');
        $expense = $expenses->sum('amount');

        return (object) [
            'revenue' => $revenue, 'cogs' => $cogs, 'gross' => $revenue - $cogs, 'expense' => $expense, 'net' => $revenue - $cogs - $expense,
            'count' => $invoices->count(), 'expenses' => $expenses->groupBy('category')->map->sum('amount')->sortDesc(),
        ];
    }

    public static function inventoryValue(?int $branchId = null): float
    {
        return Store::stocks()->when($branchId, fn ($c) => $c->where('branch_id', $branchId))->sum(fn ($s) => $s->qty_on_hand * $s->variant->average_cost_price);
    }

    public static function receivables(): object
    {
        $open = Store::invoices()->filter(self::isOpen(...));
        $overdue = $open->filter(fn ($i) => $i->due_date < today());

        return (object) ['rows' => $open, 'total' => $open->sum(fn ($i) => $i->total - $i->paid_amount), 'overdue' => $overdue->sum(fn ($i) => $i->total - $i->paid_amount), 'overdueCount' => $overdue->count()];
    }

    public static function payables(): object
    {
        $open = Store::payables()->where('status', '!=', 'paid');
        $soon = $open->filter(fn ($p) => $p->due_date <= today()->addDays(7));

        return (object) ['rows' => $open, 'total' => $open->sum(fn ($p) => $p->total_amount - $p->paid_amount), 'soon' => $soon->sum(fn ($p) => $p->total_amount - $p->paid_amount), 'soonCount' => $soon->count()];
    }

    /** Warna tetap per kategori (urutan id) supaya tidak berganti saat peringkatnya berubah. */
    private const CATEGORY_COLORS = ['#2F5DA8', '#D97706', '#0B8F80', '#8A5BB5', '#4F92D3'];

    /** @return array<int, array{label: string, value: float, color: string}> penjualan bersih per kategori, terbesar dulu */
    public static function byCategory(Collection $invoices): array
    {
        $sums = [];
        foreach ($invoices as $inv) {
            // Diskon invoice dibagi rata supaya jumlahnya sama dengan angka Penjualan
            $ratio = $inv->subtotal > 0 ? $inv->total / $inv->subtotal : 1;
            foreach ($inv->items as $i) {
                $sums[$i->variant->product->category_id] = ($sums[$i->variant->product->category_id] ?? 0) + $i->subtotal * $ratio;
            }
        }
        $out = [];
        $other = 0;
        foreach (array_values(Store::data()->categories) as $n => $c) {
            if (! isset(self::CATEGORY_COLORS[$n])) {
                $other += $sums[$c->id] ?? 0;
            } elseif ($sums[$c->id] ?? 0) {
                $out[] = ['label' => $c->name, 'value' => $sums[$c->id], 'color' => self::CATEGORY_COLORS[$n]];
            }
        }
        usort($out, fn ($a, $b) => $b['value'] <=> $a['value']);

        return $other ? [...$out, ['label' => 'Lainnya', 'value' => $other, 'color' => '#98A2B3']] : $out;
    }

    public static function unpaidCommission(): float
    {
        return Store::commissions()->where('status', '!=', 'paid')->sum('commission_amount');
    }

    public static function lowStock(): Collection
    {
        return Store::stocks()->where('status', '!=', 'aman')->sortBy(fn ($s) => $s->qty_on_hand - $s->min_stock)->values();
    }

    public static function lateDeliveries(): Collection
    {
        return Store::deliveries()->where('status', 'dikirim')->filter(fn ($d) => $d->delivery_date < today())->sortBy('delivery_date')->values();
    }

    /** Perubahan harga beli 30 hari terakhir, terbesar lebih dulu. */
    public static function priceChanges(int $days = 30): Collection
    {
        return collect(Store::data()->supplierPrices)
            ->filter(fn ($p) => $p->previous_price && $p->effective_date >= today()->subDays($days))
            ->reverse()->unique(fn ($p) => "$p->variant_id-$p->supplier_id")
            ->each(fn ($p) => $p->change = ($p->cost_price - $p->previous_price) / $p->previous_price * 100)
            ->sortByDesc(fn ($p) => abs($p->change))->values();
    }

    /** @return array<int, array<string, mixed>> */
    public static function monthly(int $months = 12): array
    {
        $rows = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = Carbon::today()->startOfMonth()->subMonths($i);
            $pl = self::profitLoss(new Period('kustom', $m, $m->copy()->endOfMonth()));
            $rows[] = ['label' => tanggal($m, 'M y'), 'sales' => $pl->revenue, 'gross' => $pl->gross, 'expense' => $pl->expense, 'net' => $pl->net];
        }

        return $rows;
    }

    public static function agingKey(Carbon $due): string
    {
        $late = (int) $due->diffInDays(today(), false);

        return match (true) {
            $late <= 0 => 'current', $late <= 30 => '1-30', $late <= 60 => '31-60', $late <= 90 => '61-90', default => '90+'
        };
    }

    /** @return array<string, float> */
    public static function aging(Collection $rows, callable $balance): array
    {
        $result = array_fill_keys(array_keys(self::AGING), 0);
        foreach ($rows as $row) {
            $result[self::agingKey($row->due_date)] += $balance($row);
        }

        return $result;
    }
}
