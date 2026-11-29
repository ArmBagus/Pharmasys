<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\Purchasing\PurchaseOrderController;
use App\Http\Controllers\System\SettingsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\UserManagementController;
use App\Http\Controllers\Expiry\ExpiryController;
use App\Http\Controllers\Supplier\PriceComparisonController;

Route::get('/', fn() => redirect()->route('login'));

// Authentication
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tahap 3B: Settings, Subscription Switcher, Feature Toggles & Multi-Branch Switcher
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/switch-plan', [SettingsController::class, 'switchPlan'])->name('settings.switch-plan');
    Route::post('/settings/toggle-feature', [SettingsController::class, 'toggleFeature'])->name('settings.toggle-feature');
    Route::post('/settings/switch-branch', [SettingsController::class, 'switchBranch'])->name('settings.switch-branch');
    Route::post('/settings/branch-rules', [SettingsController::class, 'updateBranchSettings'])->name('settings.update-branch');

    // Tahap 4: Master Produk, Kategori & Inventori Batch FEFO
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

    // Rute Modul Berikutnya (Dilindungi Feature Toggle Middleware)
    Route::middleware('feature:owd_quick_access')->get('/owd', [DashboardController::class, 'owd'])->name('owd.index');
    Route::middleware('feature:expiry_monitoring')->get('/expiry', [DashboardController::class, 'index'])->name('expiry.index');
    Route::middleware('feature:sales_target_incentive')->get('/incentives', [DashboardController::class, 'index'])->name('incentives.index');
    Route::middleware('feature:standard_reporting')->get('/reports', [DashboardController::class, 'index'])->name('reports.index');

    Route::get('/suppliers', [DashboardController::class, 'index'])->name('suppliers.index');
    Route::get('/sales', [DashboardController::class, 'index'])->name('sales.index');
    Route::get('/notifications', [DashboardController::class, 'index'])->name('notifications.index');

    // Manajemen Pengguna & Hak Akses (RBAC)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
});
