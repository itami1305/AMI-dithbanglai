<?php

use App\Http\Controllers\Admin\App\ClientLogController;
use App\Http\Controllers\Admin\App\ExamEventController;
use App\Http\Controllers\Admin\App\ReviewController;
use App\Http\Controllers\Admin\App\SessionController;
use App\Http\Controllers\Admin\App\StudentAppController;
use App\Http\Controllers\Admin\App\TeacherController;
use App\Http\Controllers\Admin\App\TeacherReviewAdminController;
use App\Http\Controllers\Admin\App\TeacherRewardController;
use App\Http\Controllers\Admin\App\TrainingRuleController;
use App\Http\Middleware\EnsureAdminActive;
use Illuminate\Support\Facades\Route;

// Quản trị app di động: học viên, giáo viên, ca học, đánh giá, kỳ thi, nhật ký lỗi.
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', EnsureAdminActive::class])->group(function () {
    Route::prefix('students/{student}/app')->name('students.app.')->group(function () {
        Route::get('/', [StudentAppController::class, 'show'])->name('show');
        Route::put('/profile', [StudentAppController::class, 'updateProfile'])->name('profile');
        Route::post('/account', [StudentAppController::class, 'saveAccount'])->name('account');
        Route::put('/account/active', [StudentAppController::class, 'toggleAccount'])->name('account.active');
        Route::put('/enrollment', [StudentAppController::class, 'saveEnrollment'])->name('enrollment');
        Route::put('/volume', [StudentAppController::class, 'saveVolume'])->name('volume');
        Route::get('/tuition', [StudentAppController::class, 'createTuition'])->name('tuition.create');
        Route::post('/tuition', [StudentAppController::class, 'storeTuition'])->name('tuition.store');
        Route::post('/money/{kind}', [StudentAppController::class, 'storeMoney'])->whereIn('kind', ['charges', 'installments', 'payments'])->name('money.store');
        Route::delete('/money/{kind}/{id}', [StudentAppController::class, 'destroyMoney'])->whereIn('kind', ['charges', 'installments'])->whereNumber('id')->name('money.destroy');
        Route::get('/documents/{document}', [StudentAppController::class, 'document'])->whereNumber('document')->name('document');
        Route::put('/documents/{document}', [StudentAppController::class, 'reviewDocument'])->whereNumber('document')->name('document.review');
    });

    Route::resource('teachers', TeacherController::class)->except(['show', 'destroy']);
    Route::put('/teachers/{teacher}/status', [TeacherController::class, 'status'])->name('teachers.status');
    Route::post('/teachers/{teacher}/account', [TeacherController::class, 'saveAccount'])->name('teachers.account');
    Route::put('/teachers/{teacher}/account/active', [TeacherController::class, 'toggleAccount'])->name('teachers.account.active');

    Route::get('/app-sessions', [SessionController::class, 'index'])->name('app-sessions.index');
    Route::post('/app-sessions/{session}/cancel', [SessionController::class, 'cancel'])->whereNumber('session')->name('app-sessions.cancel');
    Route::get('/app-reviews', [ReviewController::class, 'index'])->name('app-reviews.index');
    Route::get('/app-reviews/{review}/edit', [ReviewController::class, 'edit'])->name('app-reviews.edit');
    Route::put('/app-reviews/{review}', [ReviewController::class, 'update'])->name('app-reviews.update');

    Route::resource('app-exams', ExamEventController::class)->parameters(['app-exams' => 'exam'])->except(['show', 'destroy']);
    Route::post('/app-exams/{exam}/students', [ExamEventController::class, 'addStudent'])->name('app-exams.students.store');
    Route::delete('/app-exams/{exam}/students/{registration}', [ExamEventController::class, 'removeStudent'])->whereNumber('registration')->name('app-exams.students.destroy');
    Route::put('/app-exams/{exam}/results', [ExamEventController::class, 'results'])->name('app-exams.results');

    Route::get('/training-rules/review', [TrainingRuleController::class, 'review'])->name('training-rules.review');
    Route::resource('training-rules', TrainingRuleController::class)->parameters(['training-rules' => 'rules'])->except(['show', 'create', 'store']);
    Route::post('/training-rules/{rules}/copy', [TrainingRuleController::class, 'copy'])->name('training-rules.copy');
    Route::put('/training-rules/{rules}/publish', [TrainingRuleController::class, 'publish'])->name('training-rules.publish');
    Route::put('/training-rules/{rules}/move', [TrainingRuleController::class, 'move'])->name('training-rules.move');

    Route::get('/app-logs', [ClientLogController::class, 'index'])->name('app-logs.index');

    Route::get('/teacher-reviews', [TeacherReviewAdminController::class, 'index'])->name('teacher-reviews.index');
    Route::get('/teacher-reviews/{teacher}', [TeacherReviewAdminController::class, 'show'])->name('teacher-reviews.show');
    Route::get('/teacher-rewards', [TeacherRewardController::class, 'index'])->name('teacher-rewards.index');
});
