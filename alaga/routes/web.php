<?php

use App\Http\Controllers\{AccountPasswordController, AlertController, AssetController, AuthController, DashboardController, DemoController, ItemController, LocaleController, ReportController, SettingsController, TransactionController, UserController};
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::post('/language', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.email');
    Route::get('/forgot-password/code', [AuthController::class, 'showResetCode'])->name('password.code');
    Route::post('/forgot-password/code', [AuthController::class, 'resetWithCode'])->name('password.code.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/password', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->name('account.password.update');

    // Inventory
    Route::get('/inventory', [ItemController::class, 'index'])->name('items.index');
    Route::middleware('role:administrator')->group(function () {
        Route::get('/inventory/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('/inventory', [ItemController::class, 'store'])->name('items.store');
        Route::get('/inventory/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('/inventory/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/inventory/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    });

    // Stock transactions
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::get('/transactions/batches', [TransactionController::class, 'batches'])->name('transactions.batches');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');

    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');

    // Assets
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
    Route::get('/assets/scan', [AssetController::class, 'scan'])->name('assets.scan');
    Route::get('/assets/lookup', [AssetController::class, 'lookup'])->name('assets.lookup');
    Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/demo', [DemoController::class, 'index'])->name('demo');
    Route::post('/demo/complete', [DemoController::class, 'complete'])->name('demo.complete');

    Route::middleware('role:administrator')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });
});
