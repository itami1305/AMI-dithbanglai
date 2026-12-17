<?php

use App\Http\Controllers\Admin\Finance\DebtController;
use App\Http\Controllers\Admin\Finance\TransactionController;
use App\Http\Controllers\Admin\Finance\VoucherController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

// Quản trị tài chính: phiếu, giao dịch, công nợ.
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/finance/vouchers', [VoucherController::class, 'index'])->name('finance.vouchers');
    Route::get('/finance/transactions', [TransactionController::class, 'index'])->name('finance.transactions');
    Route::get('/finance/debts', [DebtController::class, 'index'])->name('finance.debts');
});
