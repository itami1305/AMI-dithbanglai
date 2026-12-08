<?php

use App\Http\Controllers\Admin\ContentController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/content')->name('admin.content.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/{section}', [ContentController::class, 'index'])->name('index');
    Route::post('/{section}', [ContentController::class, 'store'])->name('store');
    Route::get('/{section}/{id}', [ContentController::class, 'edit'])->name('edit');
    Route::put('/{section}/{id}', [ContentController::class, 'update'])->name('update');
    Route::delete('/{section}/{id}', [ContentController::class, 'destroy'])->name('destroy');
});
