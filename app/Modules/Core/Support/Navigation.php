<?php

namespace App\Modules\Core\Support;

/** Menu samping. Item yang bukan hak peran tidak dirender; rutenya tetap dijaga middleware. */
class Navigation
{
    /** label, ikon, rute atau anak menu, izin, pola rute aktif */
    private const MENU = [
        '' => [['Dashboard', 'layout-dashboard', 'dashboard', null]],
        'Harian' => [
            ['Penjualan', 'receipt-text', 'sales.index', 'sales.view', 'sales.*'],
            ['Pengiriman', 'truck', 'deliveries.index', 'deliveries.view', 'deliveries.*'],
            ['Pembelian', 'shopping-cart', 'purchases.index', 'purchases.view', 'purchases.*'],
            ['Stok', 'package', [
                ['Daftar stok', 'stock.index', 'stock.view', ['stock.index', 'stock.card']],
                ['Stok opname', 'stock.opname', 'stock.adjust'],
                ['Riwayat opname', 'opnames.index', 'stock.adjust', 'opnames.*'],
                ['Transfer cabang', 'transfers.index', 'stock.transfer', 'transfers.*'],
            ]],
        ],
        'Uang' => [
            ['Piutang', 'hand-coins', 'receivables.index', 'receivables.view'],
            ['Utang supplier', 'wallet', 'payables.index', 'payables.manage', 'payables.*'],
            ['Komisi', 'percent', 'commissions.index', 'commissions.view'],
            ['Pengeluaran', 'banknote', 'expenses.index', 'expenses.manage', 'expenses.*'],
        ],
        'Kelola' => [
            ['Master data', 'database', [
                ['Produk & varian', 'products.index', 'products.view', 'products.*'],
                ['Harga & margin', 'prices.index', 'view-margin', 'prices.*'],
                ['Kategori & satuan', 'categories.index', 'products.manage'],
                ['Supplier', 'suppliers.index', 'suppliers.manage', 'suppliers.*'],
                ['Pelanggan', 'customers.index', 'customers.view', 'customers.*'],
                ['Karyawan', 'employees.index', 'employees.view', 'employees.*'],
                ['Cabang', 'branches.index', 'branches.manage', 'branches.*'],
            ]],
            ['Laporan', 'chart-column', [
                ['Laba rugi', 'reports.profit', 'view-financial-report'],
                ['Penjualan', 'reports.sales', 'reports.sales'],
                ['Stok', 'reports.stock', 'reports.stock'],
                ['Pengiriman', 'reports.deliveries', 'reports.stock'],
                ['Utang & piutang', 'reports.aging', 'reports.aging'],
                ['Komisi', 'reports.commissions', 'reports.commissions'],
                ['Konsolidasi cabang', 'reports.branches', 'reports.branches'],
            ]],
            ['Pengaturan', 'settings', [
                ['Perusahaan & dokumen', 'settings.index', 'settings.manage'],
                ['Pengguna', 'users.index', 'users.manage', 'users.*'],
                ['Jejak audit', 'audits.index', 'users.manage'],
            ]],
        ],
    ];

    /** Tombol aksi cepat di atas menu: pekerjaan yang paling sering dimulai tiap peran. */
    public static function quick(): array
    {
        return auth()->user()->can('sales.create')
            ? ['label' => 'Penjualan baru', 'url' => route('sales.create')]
            : ['label' => 'Surat jalan baru', 'url' => route('deliveries.create')];
    }

    /** @return array<string, array<int, array>> judul kelompok => item menu */
    public static function groups(): array
    {
        $user = auth()->user();
        $leaf = fn (string $label, string $route, ?string $can, $active) => [
            'label' => $label, 'url' => route($route), 'active' => request()->routeIs($active ?? $route), 'allowed' => ! $can || $user->can($can),
        ];

        return collect(self::MENU)->map(fn ($items) => collect($items)->map(function ($item) use ($leaf) {
            [$label, $icon, $target] = $item;
            if (is_string($target)) {
                return ['icon' => $icon, 'children' => null] + $leaf($label, $target, $item[3], $item[4] ?? null);
            }
            $children = collect($target)->map(fn ($c) => $leaf($c[0], $c[1], $c[2], $c[3] ?? null))->where('allowed', true)->values();
            // Satu anak saja tidak perlu dibungkus menu lipat
            if ($children->count() === 1) {
                return ['icon' => $icon, 'children' => null, 'label' => $label] + $children[0];
            }

            return ['label' => $label, 'icon' => $icon, 'children' => $children, 'active' => $children->contains('active', true), 'allowed' => $children->isNotEmpty()];
        })->where('allowed', true)->values())->reject->isEmpty()->all();
    }
}
