<?php

namespace App\Modules\Core\Http;

use App\Modules\Core\Data\Store;
use App\Modules\Core\Support\Period;
use App\Modules\Reporting\Services\Metrics;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

class DashboardController
{
    /** Tiap peran mendapat view sendiri; data di luar haknya tidak pernah diambil. */
    public function __invoke(Request $request, AuthController $auth)
    {
        $user = $request->user();
        if ($user === null) {
            if ($request->expectsJson()) {
                throw new AuthenticationException;
            }

            return $auth->login();
        }

        $period = Period::fromRequest();
        $booked = Metrics::booked($period);
        $previous = Metrics::booked($period->previous());
        $sales = $booked->sum('total');
        $before = $previous->sum('total');
        $data = [
            'period' => $period, 'sales' => $sales, 'count' => $booked->count(),
            'salesChange' => $before > 0 ? ($sales - $before) / $before * 100 : null,
        ];

        return match ($user->role) {
            'owner' => view('dashboard.owner', $data + [
                'gross' => $booked->sum('total') - $booked->sum('total_cost'), 'monthly' => Metrics::monthly(),
                'inventory' => Metrics::inventoryValue(), 'payables' => Metrics::payables(), 'commission' => ($month = Store::commissions()->where('period', now()->format('Y-m')))->sum('commission_amount'),
                'commissionWaiting' => $month->where('status', 'pending')->unique('employee_id')->count(), 'receivables' => Metrics::receivables(), 'byCategory' => Metrics::byCategory($booked), 'recent' => Store::invoices()->take(7),
                'lowStock' => Metrics::lowStock(), 'late' => Metrics::lateDeliveries(), 'prices' => Metrics::priceChanges(),
            ]),
            'admin_kantor' => view('dashboard.admin', $data + [
                'receivables' => Metrics::receivables(), 'late' => Metrics::lateDeliveries(), 'recent' => Store::invoices()->take(8),
                'undelivered' => Store::deliveries()->where('status', 'draft')->count(),
            ]),
            'kepala_gudang' => view('dashboard.warehouse', [
                'lowStock' => Metrics::lowStock(), 'late' => Metrics::lateDeliveries(), 'ready' => Store::deliveries()->where('status', 'draft')->values(),
                'incoming' => Store::purchases()->whereIn('status', ['dikirim', 'diterima_sebagian'])->values(),
                'transfers' => Store::transfers()->where('status', '!=', 'diterima')->values(),
            ]),
            'sales' => view('dashboard.sales', $data + [
                'commission' => Store::commissions()->where('period', now()->format('Y-m'))->sum('commission_amount'),
                'approved' => Store::commissions()->where('status', 'approved')->sum('commission_amount'),
                'recent' => Store::invoices()->take(8), 'open' => Metrics::receivables(),
            ]),
        };
    }
}
