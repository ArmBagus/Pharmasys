<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Expiry\ExpiryController;
use App\Http\Controllers\IncentiveController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\Purchasing\PurchaseOrderController;
use App\Http\Controllers\Report\ReportController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Supplier\PriceComparisonController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\System\SettingsController;
use App\Http\Controllers\User\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

// Authentication
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Settings, Subscription Switcher, Feature Toggles & Multi-Branch Switcher
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/switch-plan', [SettingsController::class, 'switchPlan'])->name('settings.switch-plan');
    Route::post('/settings/toggle-feature', [SettingsController::class, 'toggleFeature'])->name('settings.toggle-feature');
    Route::post('/settings/switch-branch', [SettingsController::class, 'switchBranch'])->name('settings.switch-branch');
    Route::post('/settings/branch-rules', [SettingsController::class, 'updateBranchSettings'])->name('settings.update-branch');

    // Master Produk, Kategori & Inventori Batch FEFO
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/categories', [ProductController::class, 'storeCategory'])->name('categories.store');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/adjustment', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustment');

    // Fitur 8: Expiry Date Management
    Route::middleware('feature:expiry_monitoring')->group(function () {
        Route::get('/expiry', [ExpiryController::class, 'index'])->name('expiry.index');
        Route::post('/expiry/{id}/dispose', [ExpiryController::class, 'disposeBatch'])->name('expiry.dispose');
    });

    // Fitur 6: Supplier Price Comparison
    Route::middleware('feature:supplier_management')->group(function () {
        Route::get('/supplier-comparison', [PriceComparisonController::class, 'index'])->name('supplier-comparison.index');
        Route::post('/supplier-comparison', [PriceComparisonController::class, 'store'])->name('supplier-comparison.store');
        Route::post('/supplier-comparison/{id}/preferred', [PriceComparisonController::class, 'setPreferred'])->name('supplier-comparison.preferred');
        Route::delete('/supplier-comparison/{id}', [PriceComparisonController::class, 'destroy'])->name('supplier-comparison.destroy');
    });

    // Modul 1: Purchasing & Faktur Pembelian (Deteksi Selisih Harga >= 40%)
    Route::prefix('purchasing')->name('purchasing.')->group(function () {
        Route::get('/', [PurchaseOrderController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseOrderController::class, 'create'])->name('create');
        Route::post('/', [PurchaseOrderController::class, 'store'])->name('store');
        Route::get('/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('show');
    });

    // OWD Quick Access
    Route::middleware('feature:owd_quick_access')->get('/owd', [DashboardController::class, 'owd'])->name('owd.index');

    // Modul 3: Reporting & Analytics (Keuangan, Penjualan, Pembelian, FEFO & Export CSV)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export', [ReportController::class, 'export'])->name('export');
    });

    // Supplier Management
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/suppliers/{id}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
    Route::post('/suppliers/products', [SupplierController::class, 'storeProduct'])->name('suppliers.products.store');
    Route::put('/suppliers/products/{id}', [SupplierController::class, 'updateProduct'])->name('suppliers.products.update');
    Route::delete('/suppliers/products/{id}', [SupplierController::class, 'destroyProduct'])->name('suppliers.products.destroy');

    // Modul 2: Sales Management (POS FEFO & Void Transaksi)
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::post('/{sale}/void', [SaleController::class, 'void'])->name('void');
    });

    // Manajemen Pengguna & Hak Akses (RBAC)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');

    // Modul J & K: Target Penjualan & Insentif
    Route::prefix('incentives')->name('incentives.')->group(function () {
        Route::get('/', [IncentiveController::class, 'index'])->name('index');
        Route::post('/targets', [IncentiveController::class, 'storeTarget'])->name('targets.store');
        Route::post('/targets/{target}/recalculate', [IncentiveController::class, 'recalculate'])->name('targets.recalculate');
        Route::delete('/targets/{target}', [IncentiveController::class, 'destroyTarget'])->name('targets.destroy');
        Route::patch('/records/{record}/status', [IncentiveController::class, 'updateStatus'])->name('records.status');
    });

    // Modul L: Notification Center
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
    });
});