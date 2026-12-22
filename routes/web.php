<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryWebController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerWebController;
use App\Http\Controllers\ProductWebController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockTransactionWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/transactions', [StockTransactionWebController::class, 'store'])->name('transactions.store');

    Route::get('/products/export', [ProductWebController::class, 'export'])->name('products.export');
    Route::resource('products', ProductWebController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('categories', CategoryWebController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('partners', PartnerWebController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings/general', [SettingController::class, 'updateGeneral'])->name('settings.general.update');
        Route::put('/settings/notifications', [SettingController::class, 'updateNotifications'])->name('settings.notifications.update');
    });
});
