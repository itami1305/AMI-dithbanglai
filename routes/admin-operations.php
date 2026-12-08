<?php

use App\Http\Controllers\Admin\OperationsController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/questions', [OperationsController::class, 'questions'])->name('questions.index');
    Route::get('/questions/{question}/edit', [OperationsController::class, 'editQuestion'])->name('questions.edit');
    Route::put('/questions/{question}', [OperationsController::class, 'updateQuestion'])->name('questions.update');
    Route::get('/leads', [OperationsController::class, 'leads'])->name('leads.index');
});
