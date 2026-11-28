<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

// Authentication
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Placeholder rute modul berikutnya (akan diisi di Phase 4 - 8)
    Route::get('/owd', [DashboardController::class, 'index'])->name('owd.index');
    Route::get('/products', [DashboardController::class, 'index'])->name('products.index');
    Route::get('/inventory', [DashboardController::class, 'index'])->name('inventory.index');
    Route::get('/expiry', [DashboardController::class, 'index'])->name('expiry.index');
    Route::get('/suppliers', [DashboardController::class, 'index'])->name('suppliers.index');
    Route::get('/purchasing', [DashboardController::class, 'index'])->name('purchasing.index');
    Route::get('/sales', [DashboardController::class, 'index'])->name('sales.index');
    Route::get('/incentives', [DashboardController::class, 'index'])->name('incentives.index');
    Route::get('/reports', [DashboardController::class, 'index'])->name('reports.index');
    Route::get('/notifications', [DashboardController::class, 'index'])->name('notifications.index');
    Route::get('/settings', [DashboardController::class, 'index'])->name('settings.index');
});
