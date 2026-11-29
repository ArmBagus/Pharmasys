<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\System\SettingsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IncentiveController;
use App\Http\Controllers\NotificationController;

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

    // Rute Modul Berikutnya (Dilindungi Feature Toggle Middleware)
    Route::middleware('feature:owd_quick_access')->get('/owd', [DashboardController::class, 'index'])->name('owd.index');
    Route::middleware('feature:expiry_monitoring')->get('/expiry', [DashboardController::class, 'index'])->name('expiry.index');
    Route::middleware('feature:sales_target_incentive')->get('/incentives', [DashboardController::class, 'index'])->name('incentives.index');
    Route::middleware('feature:standard_reporting')->get('/reports', [DashboardController::class, 'index'])->name('reports.index');

    Route::get('/suppliers', [DashboardController::class, 'index'])->name('suppliers.index');
    Route::get('/purchasing', [DashboardController::class, 'index'])->name('purchasing.index');
    Route::get('/sales', [DashboardController::class, 'index'])->name('sales.index');
    Route::get('/notifications', [DashboardController::class, 'index'])->name('notifications.index');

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
