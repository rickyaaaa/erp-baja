<?php

namespace App\Modules\Core\Support;

use Illuminate\Support\Facades\Gate;

/** Matriks hak akses (PRD bagian 9) sebagai Gate. */
class Access
{
    private const ALL = ['owner', 'admin_kantor', 'kepala_gudang', 'sales'];

    private const OFFICE = ['owner', 'admin_kantor'];

    public const MATRIX = [
        // Tiga gate data sensitif
        'view-cost-price' => ['owner'],
        'view-margin' => ['owner'],
        'view-financial-report' => ['owner'],

        'sales.view' => self::ALL,
        'sales.create' => ['owner', 'admin_kantor', 'sales'],
        'sales.manage' => self::OFFICE,
        'receivables.view' => ['owner', 'admin_kantor', 'sales'],
        'receivables.manage' => self::OFFICE,

        'purchases.view' => ['owner', 'admin_kantor', 'kepala_gudang'],
        'purchases.manage' => self::OFFICE,
        'purchases.receive' => ['owner', 'admin_kantor', 'kepala_gudang'],
        'purchases.price' => self::OFFICE,
        'payables.manage' => self::OFFICE,

        'stock.view' => self::ALL,
        'stock.card' => ['owner', 'admin_kantor', 'kepala_gudang'],
        'stock.adjust' => ['owner', 'kepala_gudang'],
        'stock.approve' => ['owner'],
        'stock.transfer' => ['owner', 'kepala_gudang'],

        'deliveries.view' => self::ALL,
        'deliveries.manage' => ['owner', 'admin_kantor', 'kepala_gudang'],

        'commissions.view' => ['owner', 'admin_kantor', 'sales'],
        'commissions.manage' => ['owner'],
        'expenses.manage' => ['owner'],

        'products.view' => self::ALL,
        'products.manage' => self::OFFICE,
        'suppliers.manage' => self::OFFICE,
        'customers.view' => self::ALL,
        'customers.manage' => self::OFFICE,
        'employees.view' => self::OFFICE,
        'employees.manage' => ['owner'],
        'branches.manage' => ['owner'],
        'reports.branches' => ['owner'],

        'reports.sales' => self::OFFICE,
        'reports.stock' => ['owner', 'admin_kantor', 'kepala_gudang'],
        'reports.aging' => self::OFFICE,
        'reports.commissions' => ['owner'],

        'users.manage' => ['owner'],
        'settings.manage' => ['owner'],
    ];

    /** Hanya berlaku saat fitur cabang dinyalakan. */
    private const MULTI_BRANCH = ['stock.transfer', 'branches.manage', 'reports.branches'];

    public static function register(): void
    {
        foreach (self::MATRIX as $ability => $roles) {
            Gate::define($ability, fn ($user) => in_array($user->role, $roles, true) && (BranchContext::multi() || ! in_array($ability, self::MULTI_BRANCH, true)));
        }
    }
}
