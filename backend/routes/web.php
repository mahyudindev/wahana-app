<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeviceController;
use App\Http\Controllers\Web\MemberController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\ShiftController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Web\TransactionController;
use App\Http\Controllers\Web\WahanaController;
use App\Http\Controllers\Web\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Shifts (mandatory cashier control)
    Route::middleware('role:owner,admin,supervisor,cashier')->group(function () {
        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
        Route::post('/shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
    });

    // Members & Cards
    Route::middleware('role:owner,admin,supervisor,cashier,auditor')->group(function () {
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
    });
    Route::middleware('role:owner,admin,supervisor,cashier')->group(function () {
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::patch('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('/members/{member}/status', [MemberController::class, 'updateStatus'])->name('members.status');
        Route::post('/cards/{card}/block', [MemberController::class, 'blockCard'])->name('cards.block');
        Route::post('/cards/{card}/replace', [MemberController::class, 'replaceCard'])->name('cards.replace');
    });

    // Wallet & Top-Up
    Route::middleware('role:owner,admin,supervisor,cashier,auditor')->group(function () {
        Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    });
    Route::middleware('role:owner,admin,supervisor,cashier')->group(function () {
        Route::post('/wallet/topups', [WalletController::class, 'topup'])->name('wallet.topups');
    });
    Route::middleware('role:owner,supervisor')->group(function () {
        Route::post('/wallet/adjustments', [WalletController::class, 'adjust'])->name('wallet.adjustments');
        Route::post('/wallet/reconcile', [WalletController::class, 'reconcile'])->name('wallet.reconcile');
    });

    // Transactions & Refunds
    Route::middleware('role:owner,admin,supervisor,cashier,operator,auditor')->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    });
    Route::middleware('role:owner,supervisor')->group(function () {
        Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund'])->name('transactions.refund');
    });

    // Wahana
    Route::middleware('role:owner,admin,supervisor,cashier,operator,auditor')->group(function () {
        Route::get('/wahana', [WahanaController::class, 'index'])->name('wahana.index');
    });
    Route::middleware('role:owner,admin')->group(function () {
        Route::post('/wahana', [WahanaController::class, 'store'])->name('wahana.store');
        Route::patch('/wahana/{wahana}', [WahanaController::class, 'update'])->name('wahana.update');
        Route::post('/wahana/categories', [WahanaController::class, 'storeCategory'])->name('wahana.categories.store');
    });

    // Reports & PDF/Excel/CSV Exports
    Route::middleware('role:owner,admin,supervisor,auditor')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/csv', [ReportController::class, 'exportCsv'])->name('export.csv');
    });

    // Staff (Owner)
    Route::middleware('role:owner')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    });

    // Devices (Owner, Admin, Supervisor view)
    Route::middleware('role:owner,admin,supervisor')->group(function () {
        Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    });
    Route::middleware('role:owner,admin')->group(function () {
        Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])->name('devices.revoke');
    });

    // Settings & Audit Logs (Owner)
    Route::middleware('role:owner')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::patch('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
