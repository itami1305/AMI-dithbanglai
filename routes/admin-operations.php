<?php

use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/questions', [OperationsController::class, 'questions'])->name('questions.index');
    Route::get('/questions/{question}/edit', [OperationsController::class, 'editQuestion'])->name('questions.edit');
    Route::put('/questions/{question}', [OperationsController::class, 'updateQuestion'])->name('questions.update');
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/address/wards', [LeadController::class, 'wards'])->name('address.wards');
    Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])->name('leads.notes.store');
    Route::get('/leads/{lead}/convert', [LeadController::class, 'showConvert'])->name('leads.convert.form');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
});
