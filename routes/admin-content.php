<?php

use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ExamSchoolController;
use App\Http\Controllers\Admin\ExamSchoolImportController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

// Registered before the generic /{section} routes so /admin/content/schools reaches the dedicated controller.
Route::prefix('admin/content/schools')->name('admin.schools.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/', [ExamSchoolController::class, 'index'])->name('index');
    Route::get('/create', [ExamSchoolController::class, 'create'])->name('create');
    Route::post('/', [ExamSchoolController::class, 'store'])->name('store');
    Route::get('/{school}/edit', [ExamSchoolController::class, 'edit'])->name('edit');
    Route::put('/{school}', [ExamSchoolController::class, 'update'])->name('update');
    Route::post('/{school}/approve', [ExamSchoolController::class, 'approve'])->name('approve');
    Route::get('/{school}/files/{kind}', [ExamSchoolController::class, 'file'])->name('file');
});

// Website settings have typed values (text, file, color...), so they also use a dedicated controller.
Route::prefix('admin/content/site')->name('admin.settings.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/', [SiteSettingController::class, 'index'])->name('index');
    Route::get('/create', [SiteSettingController::class, 'create'])->name('create');
    Route::post('/', [SiteSettingController::class, 'store'])->name('store');
    Route::get('/{setting}', [SiteSettingController::class, 'edit'])->name('edit');
    Route::put('/{setting}', [SiteSettingController::class, 'update'])->name('update');
});

Route::prefix('admin/content')->name('admin.content.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::get('/courses/{course}/packages/{package}/edit', [ContentController::class, 'editCoursePackage'])->name('courses.packages.edit');
    Route::put('/courses/{course}/packages/{package}', [ContentController::class, 'updateCoursePackage'])->name('courses.packages.update');
    Route::get('/schools/import', fn () => view('admin.school-import'))->name('schools.import.form');
    Route::post('/schools/import', ExamSchoolImportController::class)->name('schools.import');
    Route::get('/{section}', [ContentController::class, 'index'])->name('index');
    Route::post('/{section}', [ContentController::class, 'store'])->name('store');
    Route::get('/{section}/{id}', [ContentController::class, 'edit'])->name('edit');
    Route::put('/{section}/{id}', [ContentController::class, 'update'])->name('update');
    Route::delete('/{section}/{id}', [ContentController::class, 'destroy'])->name('destroy');
});
