<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\ExamScheduleController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\LicenseClassController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuestionSetController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Middleware\VerifyApiKey;
use Illuminate\Support\Facades\Route;

// App di động (/v1/app/*): xác thực bằng token người dùng, không dùng API_KEY.
require __DIR__.'/app.php';

// Tiền tố /v1 khai báo trong bootstrap/app.php. Đặc tả: docs/api-endpoints.md
Route::middleware(['throttle:api', VerifyApiKey::class])->name('api.')->group(function () {
    Route::middleware('cache.headers:private;etag')->group(function () {
        Route::get('/site', [SiteController::class, 'show'])->name('site');
        Route::get('/license-classes', [LicenseClassController::class, 'index'])->name('license-classes');
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('/question-sets', [QuestionSetController::class, 'index'])->name('question-sets.index');
        Route::get('/question-sets/{code}/questions', [QuestionSetController::class, 'questions'])->name('question-sets.questions');
        Route::get('/questions', [QuestionController::class, 'batch'])->name('questions.batch');
        Route::get('/questions/index', [QuestionController::class, 'sitemap'])->name('questions.sitemap');
        Route::get('/questions/{number}', [QuestionController::class, 'show'])->where('number', '[0-9]{1,5}')->name('questions.show');
        Route::get('/exam-schedules', [ExamScheduleController::class, 'index'])->name('exam-schedules');
    });

    Route::get('/questions/{number}/image', [QuestionController::class, 'image'])->where('number', '[0-9]{1,5}')->name('questions.image');
    Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
});
