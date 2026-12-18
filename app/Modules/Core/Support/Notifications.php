<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Data\Store;
use App\Modules\Reporting\Services\Metrics;

/** Hal yang menunggu tindakan: isi lonceng dan kartu "Perlu dikerjakan", sesuai hak peran. */
class Notifications
{
    public static function for(object $user): array
    {
        // Dipakai lonceng dan kartu dashboard dalam satu halaman, jadi cukup dihitung sekali
        return Store::data()->memo['notices-'.$user->id.'-'.BranchContext::id()] ??= self::collect($user);
    }

    private static function collect(object $user): array
    {
        $out = [];
        if ($user->can('receivables.view') && ($r = Metrics::receivables())->overdueCount) {
            $out[] = ['icon' => 'hand-coins', 'urgent' => true, 'title' => "$r->overdueCount piutang lewat jatuh tempo", 'text' => 'Tagih '.rupiah($r->overdue), 'url' => route('receivables.index', ['umur' => 'telat'])];
        }
        if ($user->can('payables.manage') && ($p = Metrics::payables())->soonCount) {
            $out[] = ['icon' => 'wallet', 'urgent' => true, 'title' => "$p->soonCount utang segera jatuh tempo", 'text' => 'Siapkan '.rupiah($p->soon).' dalam 7 hari', 'url' => route('payables.index', ['umur' => 'segera'])];
        }
        if ($user->can('stock.card') && $n = Metrics::lowStock()->count()) {
            $out[] = ['icon' => 'package', 'urgent' => false, 'title' => "$n stok menipis", 'text' => BranchContext::multi() ? 'Pesan ke supplier atau transfer cabang' : 'Pesan lagi ke supplier', 'url' => route('stock.index', ['status' => 'menipis'])];
        }
        if ($user->can('stock.adjust') && ($waiting = Store::opnames()->where('status', 'pending'))->isNotEmpty()) {
            $n = $waiting->count();
            $url = $n === 1 ? route('opnames.show', $waiting->first()->id) : route('opnames.index', ['status' => 'pending']);
            $out[] = $user->can('stock.approve')
                ? ['icon' => 'clipboard-check', 'urgent' => true, 'title' => "$n stok opname menunggu persetujuan", 'text' => 'Stok baru berubah setelah Anda setujui', 'url' => $url]
                : ['icon' => 'clipboard-check', 'urgent' => false, 'title' => "$n stok opname menunggu owner", 'text' => 'Stok belum berubah sampai disetujui', 'url' => $url];
        }
        if ($n = Metrics::lateDeliveries()->count()) {
            $out[] = ['icon' => 'truck', 'urgent' => false, 'title' => "$n pengiriman belum dikonfirmasi", 'text' => 'Sudah dikirim, belum ditandai diterima', 'url' => route('deliveries.index', ['status' => 'tertunda'])];
        }
        if ($user->can('purchases.receive') && $n = Store::purchases()->whereIn('status', ['dikirim', 'diterima_sebagian'])->count()) {
            $out[] = ['icon' => 'package-check', 'urgent' => false, 'title' => "$n pesanan menunggu barang datang", 'text' => 'Catat penerimaan saat barang tiba', 'url' => route('purchases.index', ['status' => 'menunggu'])];
        }
        if ($user->can('commissions.manage') && ($c = Store::commissions()->where('status', 'pending')->where('period', '<', now()->format('Y-m')))->isNotEmpty()) {
            $out[] = ['icon' => 'percent', 'urgent' => false, 'title' => 'Komisi menunggu persetujuan', 'text' => rupiah($c->sum('commission_amount')).' dari bulan sebelumnya', 'url' => route('commissions.index', ['periode' => $c->max('period')])];
        }
        if ($user->can('sales.create') && $n = Store::invoices()->where('status', 'draft')->count()) {
            $out[] = ['icon' => 'receipt-text', 'urgent' => false, 'title' => "$n invoice masih draft", 'text' => 'Terbitkan supaya stok berkurang', 'url' => route('sales.index', ['status' => 'draft'])];
        }

        return $out;
    }
}
