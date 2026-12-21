<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeviceController;
use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\MemberController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\ShiftController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Web\TicketController;
use App\Http\Controllers\Web\TransactionController;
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

    // Shifts (monitoring)
    Route::middleware('role:owner,admin,supervisor,cashier,auditor')->group(function () {
        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    });

    // Members & Cards (monitoring)
    Route::middleware('role:owner,admin,supervisor,cashier,auditor')->group(function () {
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
    });

    // Wallet & Ledger (monitoring + integrity check)
    Route::middleware('role:owner,admin,supervisor,cashier,auditor')->group(function () {
        Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    });
    Route::middleware('role:owner,supervisor')->group(function () {
        Route::post('/wallet/reconcile', [WalletController::class, 'reconcile'])->name('wallet.reconcile');
    });

    // Transactions (monitoring)
    Route::middleware('role:owner,admin,supervisor,cashier,operator,auditor')->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    });

    // Ticket Packages & Entry Pricing
    Route::middleware('role:owner,admin,supervisor,cashier,operator,auditor')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    });
    Route::middleware('role:owner,admin')->group(function () {
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    });

    // Operational Expenses
    Route::middleware('role:owner,admin,supervisor,auditor')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    });
    Route::middleware('role:owner,admin,supervisor')->group(function () {
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    });
    Route::middleware('role:owner,admin')->group(function () {
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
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

    // Devices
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
