<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\CriticalQuestionController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\ProtectQuizData;
use Illuminate\Support\Facades\Route;

require __DIR__.'/admin-auth.php';
require __DIR__.'/admin-content.php';
require __DIR__.'/admin-operations.php';
require __DIR__.'/admin-app.php';
require __DIR__.'/admin-finance.php';
require __DIR__.'/teacher.php';

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/khoa-hoc', [CourseController::class, 'index'])->name('courses.index');
Route::get('/khoa-hoc/{slug}', [CourseController::class, 'show'])->name('courses.show');
Route::get('/lich-thi', ScheduleController::class)->name('schedule');
Route::get('/truong-thi', [SchoolController::class, 'index'])->name('schools');
Route::post('/truong-thi/dang-ky-doi-tac', [PartnerApplicationController::class, 'store'])->middleware('throttle:lead')->name('partner.store');
Route::get('/dia-chi/xa-phuong', [PartnerApplicationController::class, 'wards'])->middleware('throttle:60,1')->name('address.wards');
Route::get('/thi-thu', [QuizController::class, 'show'])->name('quiz.show');
Route::get('/cau-diem-liet', [CriticalQuestionController::class, 'index'])->name('critical.index');
Route::get('/cau-diem-liet/{slug}', [CriticalQuestionController::class, 'show'])
    ->where('slug', 'cau-[0-9]+[a-z0-9-]*')->name('critical.show');
Route::get('/meo-thi', [PageController::class, 'tips'])->name('tips');
Route::get('/lien-he', [PageController::class, 'contact'])->name('contact');
// Hai trang App Store và Google Play bắt buộc có; địa chỉ khai trong hồ sơ cửa hàng nên không đổi.
Route::get('/chinh-sach-bao-mat', [PageController::class, 'privacy'])->name('privacy');
Route::get('/xoa-tai-khoan', [PageController::class, 'accountDeletion'])->name('account-deletion');
Route::post('/dang-ky-tu-van', [LeadController::class, 'store'])->middleware('throttle:lead')->name('lead.store');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);

// Dữ liệu đề thi. block(): xếp hàng các request cùng phiên để không ghi đè session.
Route::prefix('thi-thu/api')->middleware(ProtectQuizData::class)->group(function () {
    Route::post('/bat-dau', [QuizController::class, 'start'])->middleware('throttle:quiz-start')->block(10, 10)->name('quiz.start');
    Route::post('/cau-hoi', [QuizController::class, 'question'])->middleware('throttle:quiz')->block(10, 10)->name('quiz.question');
    Route::post('/tra-loi', [QuizController::class, 'answer'])->middleware('throttle:quiz')->block(10, 10)->name('quiz.answer');
    Route::post('/nop-bai', [QuizController::class, 'submit'])->middleware('throttle:quiz')->block(10, 10)->name('quiz.submit');
    Route::get('/hinh/{quiz}/{index}', [QuizController::class, 'image'])
        ->where(['quiz' => '[A-Za-z0-9]{24}', 'index' => '[0-9]{1,3}'])
        ->middleware('throttle:quiz')->block(10, 10)->name('quiz.image');
});
