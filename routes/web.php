<?php

use App\Modules\Commission\Http\CommissionController;
use App\Modules\Core\Http\AccountReady;
use App\Modules\Core\Http\AuthController;
use App\Modules\Core\Http\DashboardController;
use App\Modules\Delivery\Http\DeliveryController;
use App\Modules\Finance\Http\FinanceController;
use App\Modules\Inventory\Http\InventoryController;
use App\Modules\MasterData\Http\BranchController;
use App\Modules\MasterData\Http\MasterDataController;
use App\Modules\Purchasing\Http\PurchaseController;
use App\Modules\Reporting\Http\ReportController;
use App\Modules\Sales\Http\SalesController;
use App\Modules\Settings\Http\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('masuk', 'login')->name('login');
    Route::post('masuk', 'attempt')->name('login.attempt');
    Route::post('masuk/demo', 'demo')->name('login.demo');
    Route::view('lupa-password', 'auth.forgot')->name('password.request');
});

Route::middleware(['auth', AccountReady::class])->group(function () {
    Route::post('keluar', [AuthController::class, 'logout'])->name('logout');
    Route::post('cabang-aktif', [AuthController::class, 'switchBranch'])->name('branch.switch');
    Route::view('ganti-password', 'auth.change-password')->name('password.change');
    Route::post('ganti-password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('profil', [AuthController::class, 'profile'])->name('profile');
    Route::post('profil', [AuthController::class, 'saveProfile'])->name('profile.save');
    Route::get('/', DashboardController::class)->withoutMiddleware('auth')->name('dashboard');

    Route::controller(SalesController::class)->prefix('penjualan')->name('sales.')->group(function () {
        Route::get('/', 'index')->name('index')->can('sales.view');
        Route::get('baru', 'create')->name('create')->can('sales.create');
        Route::get('{id}', 'show')->name('show')->can('sales.view')->whereNumber('id');
        Route::get('{id}/ringkas', 'panel')->name('panel')->can('sales.view');
        Route::get('{id}/cetak', 'print')->name('print')->can('sales.view');
        Route::get('{id}/ubah', 'create')->name('edit')->can('sales.create')->whereNumber('id');
        Route::post('/', 'store')->name('store')->can('sales.create');
        Route::post('{id}', 'store')->name('update')->can('sales.create')->whereNumber('id');
        Route::post('{id}/terbitkan', 'issue')->name('issue')->can('sales.create')->whereNumber('id');
        Route::post('{id}/batalkan', 'cancel')->name('cancel')->can('sales.create')->whereNumber('id');
        Route::post('{id}/bayar', 'pay')->name('pay')->can('receivables.manage')->whereNumber('id');
    });

    Route::controller(PurchaseController::class)->prefix('pembelian')->name('purchases.')->group(function () {
        Route::get('/', 'index')->name('index')->can('purchases.view');
        Route::get('baru', 'create')->name('create')->can('purchases.manage');
        Route::get('{id}', 'show')->name('show')->can('purchases.view')->whereNumber('id');
        Route::get('{id}/terima', 'receive')->name('receive')->can('purchases.receive');
        Route::get('{id}/ubah', 'create')->name('edit')->can('purchases.manage')->whereNumber('id');
        Route::post('/', 'store')->name('store')->can('purchases.manage');
        Route::post('{id}', 'store')->name('update')->can('purchases.manage')->whereNumber('id');
        Route::post('{id}/pesan', 'order')->name('order')->can('purchases.manage')->whereNumber('id');
        Route::post('{id}/batalkan', 'cancel')->name('cancel')->can('purchases.manage')->whereNumber('id');
        Route::post('{id}/terima', 'storeReceipt')->name('receive.store')->can('purchases.receive')->whereNumber('id');
    });

    Route::controller(InventoryController::class)->group(function () {
        Route::get('stok', 'index')->name('stock.index')->can('stock.view');
        Route::get('stok/{branch}/{variant}', 'card')->name('stock.card')->can('stock.card')->whereNumber(['branch', 'variant']);
        Route::get('stok-opname', 'opname')->name('stock.opname')->can('stock.adjust');
        Route::get('transfer', 'transfers')->name('transfers.index')->can('stock.transfer');
        Route::get('transfer/baru', 'transferCreate')->name('transfers.create')->can('stock.transfer');
        Route::get('transfer/{id}', 'transferShow')->name('transfers.show')->can('stock.transfer')->whereNumber('id');
        Route::post('stok-opname', 'storeOpname')->name('stock.opname.store')->can('stock.adjust');
        Route::get('stok-opname/riwayat', 'opnames')->name('opnames.index')->can('stock.adjust');
        Route::get('stok-opname/{id}', 'opnameShow')->name('opnames.show')->can('stock.adjust')->whereNumber('id');
        Route::post('stok-opname/{id}/setujui', 'approveOpname')->name('opnames.approve')->can('stock.approve')->whereNumber('id');
        Route::post('stok-opname/{id}/tolak', 'rejectOpname')->name('opnames.reject')->can('stock.approve')->whereNumber('id');
        Route::post('transfer', 'storeTransfer')->name('transfers.store')->can('stock.transfer');
        Route::post('transfer/{id}/kirim', 'sendTransfer')->name('transfers.send')->can('stock.transfer')->whereNumber('id');
        Route::post('transfer/{id}/terima', 'receiveTransfer')->name('transfers.receive')->can('stock.transfer')->whereNumber('id');
        Route::post('transfer/{id}/hapus', 'deleteTransfer')->name('transfers.delete')->can('stock.transfer')->whereNumber('id');
    });

    Route::controller(DeliveryController::class)->prefix('pengiriman')->name('deliveries.')->group(function () {
        Route::get('/', 'index')->name('index')->can('deliveries.view');
        Route::get('baru', 'create')->name('create')->can('deliveries.manage');
        Route::get('{id}', 'show')->name('show')->can('deliveries.view')->whereNumber('id');
        Route::get('{id}/cetak', 'print')->name('print')->can('deliveries.view');
        Route::post('/', 'store')->name('store')->can('deliveries.manage');
        Route::post('{id}/kirim', 'send')->name('send')->can('deliveries.manage')->whereNumber('id');
        Route::post('{id}/terima', 'received')->name('received')->can('deliveries.manage')->whereNumber('id');
        Route::post('{id}/dicetak', 'printed')->name('printed')->can('deliveries.view')->whereNumber('id');
    });

    Route::controller(FinanceController::class)->group(function () {
        Route::get('piutang', 'receivables')->name('receivables.index')->can('receivables.view');
        Route::get('utang', 'payables')->name('payables.index')->can('payables.manage');
        Route::get('utang/{id}', 'payable')->name('payables.show')->can('payables.manage')->whereNumber('id');
        Route::get('pengeluaran', 'expenses')->name('expenses.index')->can('expenses.manage');
        Route::get('pengeluaran/form/{id?}', 'expenseForm')->name('expenses.form')->can('expenses.manage');
        Route::post('utang/{id}/bayar', 'payPayable')->name('payables.pay')->can('payables.manage')->whereNumber('id');
        Route::post('pengeluaran/simpan/{id?}', 'saveExpense')->name('expenses.save')->can('expenses.manage')->whereNumber('id');
        Route::post('pengeluaran/{id}/hapus', 'deleteExpense')->name('expenses.delete')->can('expenses.manage')->whereNumber('id');
    });
    Route::get('komisi', CommissionController::class)->name('commissions.index')->can('commissions.view');
    Route::post('komisi/{employee}/{period}/setujui', [CommissionController::class, 'approve'])->name('commissions.approve')->can('commissions.manage')->whereNumber('employee');
    Route::post('komisi/{employee}/{period}/bayar', [CommissionController::class, 'pay'])->name('commissions.pay')->can('commissions.manage')->whereNumber('employee');

    Route::controller(MasterDataController::class)->prefix('master')->group(function () {
        Route::get('produk', 'products')->name('products.index')->can('products.view');
        Route::get('produk/baru', 'productForm')->name('products.create')->can('products.manage');
        Route::get('produk/{id}', 'product')->name('products.show')->can('products.view')->whereNumber('id');
        Route::get('produk/{id}/ubah', 'productForm')->name('products.edit')->can('products.manage');
        Route::get('harga', 'prices')->name('prices.index')->can('view-margin');
        Route::get('harga/{id}', 'price')->name('prices.show')->can('view-margin')->whereNumber('id');
        Route::get('kategori', 'categories')->name('categories.index')->can('products.manage');
        Route::get('supplier', 'suppliers')->name('suppliers.index')->can('suppliers.manage');
        Route::get('supplier/form/{id?}', 'supplierForm')->name('suppliers.form')->can('suppliers.manage');
        Route::get('supplier/{id}', 'supplier')->name('suppliers.show')->can('suppliers.manage')->whereNumber('id');
        Route::get('pelanggan', 'customers')->name('customers.index')->can('customers.view');
        Route::get('pelanggan/form/{id?}', 'customerForm')->name('customers.form')->can('customers.manage');
        Route::get('pelanggan/{id}', 'customer')->name('customers.show')->can('customers.view')->whereNumber('id');
        Route::get('karyawan', 'employees')->name('employees.index')->can('employees.view');
        Route::get('karyawan/form/{id?}', 'employeeForm')->name('employees.form')->can('employees.manage');
        Route::post('produk/simpan/{id?}', 'saveProduct')->name('products.save')->can('products.manage')->whereNumber('id');
        Route::post('harga/{id}', 'savePrice')->name('prices.save')->can('view-margin')->whereNumber('id');
        Route::post('kategori', 'saveCategory')->name('categories.save')->can('products.manage');
        Route::post('satuan', 'saveUnit')->name('units.save')->can('products.manage');
        Route::post('supplier/simpan/{id?}', 'saveSupplier')->name('suppliers.save')->can('suppliers.manage')->whereNumber('id');
        Route::post('pelanggan/simpan/{id?}', 'saveCustomer')->name('customers.save')->can('customers.manage')->whereNumber('id');
        Route::post('karyawan/simpan/{id?}', 'saveEmployee')->name('employees.save')->can('employees.manage')->whereNumber('id');
    });
    Route::controller(BranchController::class)->prefix('master/cabang')->name('branches.')->group(function () {
        Route::get('/', 'index')->name('index')->can('branches.manage');
        Route::get('form/{id?}', 'form')->name('form')->can('branches.manage');
        Route::post('simpan/{id?}', 'save')->name('save')->can('branches.manage')->whereNumber('id');
    });

    Route::controller(ReportController::class)->prefix('laporan')->name('reports.')->group(function () {
        Route::get('laba-rugi', 'profit')->name('profit')->can('view-financial-report');
        Route::get('penjualan', 'sales')->name('sales')->can('reports.sales');
        Route::get('stok', 'stock')->name('stock')->can('reports.stock');
        Route::get('pengiriman', 'deliveries')->name('deliveries')->can('reports.stock');
        Route::get('utang-piutang', 'aging')->name('aging')->can('reports.aging');
        Route::get('komisi', 'commissions')->name('commissions')->can('reports.commissions');
        Route::get('konsolidasi', 'branches')->name('branches')->can('reports.branches');
    });

    Route::controller(SettingsController::class)->prefix('pengaturan')->group(function () {
        Route::get('/', 'index')->name('settings.index')->can('settings.manage');
        Route::get('pengguna', 'users')->name('users.index')->can('users.manage');
        Route::get('pengguna/form/{id?}', 'userForm')->name('users.form')->can('users.manage');
        Route::get('jejak-audit', 'audits')->name('audits.index')->can('users.manage');
        Route::post('/', 'save')->name('settings.save')->can('settings.manage');
        Route::post('muat-ulang-data', 'resetDemo')->name('settings.reset')->can('settings.manage');
        Route::get('pengguna/{id}/password', 'passwordForm')->name('users.password')->can('users.manage')->whereNumber('id');
        Route::post('pengguna/simpan/{id?}', 'saveUser')->name('users.save')->can('users.manage')->whereNumber('id');
        Route::post('pengguna/{id}/password', 'resetPassword')->name('users.password.save')->can('users.manage')->whereNumber('id');
        Route::post('pengguna/{id}/status', 'toggleUser')->name('users.toggle')->can('users.manage')->whereNumber('id');
    });
});
