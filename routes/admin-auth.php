<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [AuthController::class, 'loginForm'])->middleware('guest:admin')->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware(['guest:admin', 'throttle:5,1'])->name('admin.login.submit');
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/users', [UsersController::class, 'index'])->name('users.index');
    Route::post('/users', [UsersController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UsersController::class, 'update'])->name('users.update');
});
