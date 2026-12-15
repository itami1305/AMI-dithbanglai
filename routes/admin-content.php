<?php

use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ExamSchoolController;
use App\Http\Controllers\Admin\ExamSchoolImportController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\TipController;
use App\Http\Controllers\Admin\VideoController;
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

// Homepage intro videos (player on the home page).
Route::prefix('admin/content/videos')->name('admin.videos.')->middleware(['auth:admin', EnsureAdminActive::class])
    ->controller(VideoController::class)->group(function () {
        Route::get('/', 'index')->name('index')->defaults('kind', 'intro');
        Route::get('/create', 'create')->name('create')->defaults('kind', 'intro');
        Route::post('/', 'store')->name('store')->defaults('kind', 'intro');
        Route::get('/{video}/edit', 'edit')->name('edit')->defaults('kind', 'intro')->whereNumber('video');
        Route::put('/{video}', 'update')->name('update')->defaults('kind', 'intro')->whereNumber('video');
        Route::delete('/{video}', 'destroy')->name('destroy')->defaults('kind', 'intro')->whereNumber('video');
    });

// Exam tips: tip cards of /meo-thi and, on the same admin page, the exam-tip videos (also shown on the home page).
Route::prefix('admin/content/tips')->name('admin.tips.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::controller(VideoController::class)->prefix('videos')->name('videos.')->group(function () {
        Route::get('/create', 'create')->name('create')->defaults('kind', 'tip');
        Route::post('/', 'store')->name('store')->defaults('kind', 'tip');
        Route::get('/{video}/edit', 'edit')->name('edit')->defaults('kind', 'tip')->whereNumber('video');
        Route::put('/{video}', 'update')->name('update')->defaults('kind', 'tip')->whereNumber('video');
        Route::delete('/{video}', 'destroy')->name('destroy')->defaults('kind', 'tip')->whereNumber('video');
    });
    Route::controller(TipController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{tip}/edit', 'edit')->name('edit')->whereNumber('tip');
        Route::put('/{tip}', 'update')->name('update')->whereNumber('tip');
        Route::delete('/{tip}', 'destroy')->name('destroy')->whereNumber('tip');
    });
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
