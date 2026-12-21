<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CardController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ShiftController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::post('/devices/pair', [DeviceController::class, 'pair'])->middleware('throttle:api-auth');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware(['throttle:api-auth', 'pos.device:optional']);

    Route::middleware(['auth:sanctum', 'pos.device:optional'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::post('/devices/heartbeat', [DeviceController::class, 'heartbeat'])
            ->middleware('pos.device:required');

        // Shifts
        Route::middleware('role:owner,admin,supervisor,cashier')->group(function () {
            Route::get('/shifts/current', [ShiftController::class, 'current']);
            Route::post('/shifts/open', [ShiftController::class, 'open']);
            Route::post('/shifts/close', [ShiftController::class, 'close']);
            Route::get('/shifts/{shift}/summary', [ShiftController::class, 'summary']);
        });

        // Members
        Route::get('/members', [MemberController::class, 'index'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::get('/members/{member}', [MemberController::class, 'show'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::post('/members', [MemberController::class, 'store'])
            ->middleware(['role:owner,admin,supervisor,cashier', 'throttle:api-financial']);
        Route::patch('/members/{member}', [MemberController::class, 'update'])
            ->middleware('role:owner,admin,supervisor,cashier');
        Route::post('/members/{member}/suspend', [MemberController::class, 'suspend'])
            ->middleware('role:owner,admin,supervisor');

        // NFC Cards
        Route::post('/cards/lookup', [CardController::class, 'lookup'])
            ->middleware(['role:owner,admin,supervisor,cashier,operator', 'throttle:api-financial']);
        Route::get('/members/{member}/cards', [CardController::class, 'indexForMember'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::post('/members/{member}/cards', [CardController::class, 'storeForMember'])
            ->middleware('role:owner,admin,supervisor,cashier');
        Route::post('/cards/{card}/block', [CardController::class, 'block'])
            ->middleware('role:owner,admin,supervisor,cashier');
        Route::post('/cards/{card}/replace', [CardController::class, 'replace'])
            ->middleware(['role:owner,admin,supervisor,cashier', 'throttle:api-financial']);

        // Wallet & Top-Up
        Route::get('/members/{member}/wallet', [WalletController::class, 'show'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::get('/members/{member}/wallet/ledger', [WalletController::class, 'ledger'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::post('/wallet/topups', [WalletController::class, 'topup'])
            ->middleware(['role:owner,admin,supervisor,cashier', 'throttle:api-financial']);
        Route::post('/wallet/adjustments', [WalletController::class, 'adjust'])
            ->middleware(['role:owner,supervisor', 'throttle:api-financial']);

        // Ticket Types / Packages
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::post('/tickets', [TicketController::class, 'store'])
            ->middleware('role:owner,admin');
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])
            ->middleware('role:owner,admin');

        // Expenses
        Route::get('/expenses', [ExpenseController::class, 'index'])
            ->middleware('role:owner,admin,supervisor,auditor');
        Route::post('/expenses', [ExpenseController::class, 'store'])
            ->middleware('role:owner,admin,supervisor');
        Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])
            ->middleware('role:owner,admin,supervisor');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])
            ->middleware('role:owner,admin');

        // Transactions & Entry Charge (POS device header optional for simplified email/password login)
        Route::post('/transactions/entry', [TransactionController::class, 'entry'])
            ->middleware(['role:owner,admin,supervisor,cashier,operator', 'throttle:api-financial']);
        Route::get('/transactions', [TransactionController::class, 'index'])
            ->middleware('role:owner,admin,supervisor,cashier,auditor');
        Route::get('/transactions/by-idempotency/{key}', [TransactionController::class, 'byIdempotencyKey'])
            ->middleware('role:owner,admin,supervisor,cashier,operator');
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])
            ->middleware('role:owner,admin,supervisor,cashier,operator,auditor');
        Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund'])
            ->middleware(['role:owner,supervisor', 'throttle:api-financial']);
        Route::post('/transactions/{transaction}/reverse', [TransactionController::class, 'reverse'])
            ->middleware(['role:owner,supervisor', 'throttle:api-financial']);

        // Reports & Exports
        Route::middleware('role:owner,admin,supervisor,auditor')->prefix('reports')->group(function () {
            Route::get('/overview', [ReportController::class, 'overview']);
            Route::get('/transactions', [ReportController::class, 'transactions']);
            Route::get('/expenses', [ReportController::class, 'expenses']);
            Route::get('/tickets', [ReportController::class, 'tickets']);
            Route::get('/cashiers', [ReportController::class, 'cashiers']);
            Route::get('/export/pdf', [ReportController::class, 'exportPdf']);
            Route::get('/export/excel', [ReportController::class, 'exportExcel']);
        });

        // Devices Management
        Route::get('/devices', [DeviceController::class, 'index'])
            ->middleware('role:owner,admin,supervisor');
        Route::post('/devices/register', [DeviceController::class, 'register'])
            ->middleware('role:owner,admin');
        Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])
            ->middleware('role:owner,admin');
    });
});
