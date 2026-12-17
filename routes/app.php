<?php

use App\Http\Controllers\Api\App\AuthController;
use App\Http\Controllers\Api\App\BookingController;
use App\Http\Controllers\Api\App\ClientLogController;
use App\Http\Controllers\Api\App\ConfigController;
use App\Http\Controllers\Api\App\FileController;
use App\Http\Controllers\Api\App\GuestController;
use App\Http\Controllers\Api\App\GuestTheoryController;
use App\Http\Controllers\Api\App\NotificationController;
use App\Http\Controllers\Api\App\SchoolManagerController;
use App\Http\Controllers\Api\App\StudentController;
use App\Http\Controllers\Api\App\TeacherBookingController;
use App\Http\Controllers\Api\App\TeacherController;
use App\Http\Controllers\Api\App\TeacherExamController;
use App\Http\Controllers\Api\App\TeacherSessionController;
use App\Http\Controllers\Api\App\TheoryController;
use App\Http\Middleware\EnsureAppRole;
use Illuminate\Support\Facades\Route;

// API của app di động, tiền tố /v1/app. Quy ước: app-mobile/CLAUDE.md mục 4.
Route::prefix('app')->name('api.app.')->group(function () {
    Route::middleware('throttle:app')->group(function () {
        Route::get('/config', [ConfigController::class, 'show'])->name('config');
        Route::get('/registration-options', [ConfigController::class, 'registrationOptions'])->name('registration-options');
    });
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:app-login')->name('login');
    Route::post('/auth/register-teacher', [AuthController::class, 'registerTeacher'])->middleware('throttle:app-login')->name('register-teacher');
    Route::post('/client-logs', [ClientLogController::class, 'store'])->middleware('throttle:app-logs')->name('client-logs');

    // Khách chưa đăng nhập: nội dung công khai của website; ôn tập và thi thử không lưu bài.
    Route::prefix('guest')->name('guest.')->group(function () {
        Route::middleware('throttle:app-guest')->group(function () {
            Route::get('/home', [GuestController::class, 'home'])->name('home');
            Route::get('/courses', [GuestController::class, 'courses'])->name('courses');
            Route::get('/schedules', [GuestController::class, 'schedules'])->name('schedules');
            Route::get('/schools', [GuestController::class, 'schools'])->name('schools');
            Route::get('/tips', [StudentController::class, 'tips'])->name('tips');
            Route::get('/critical-questions', [GuestController::class, 'criticalQuestions'])->name('critical');
            Route::get('/critical-questions/{number}', [GuestController::class, 'criticalQuestion'])->whereNumber('number')->name('critical.show');

            Route::get('/theory/classes', [GuestTheoryController::class, 'classes'])->name('theory.classes');
            Route::get('/theory/questions', [GuestTheoryController::class, 'questions'])->name('theory.questions');
            Route::post('/theory/answers', [GuestTheoryController::class, 'answer'])->name('theory.answer');
            Route::post('/theory/exams/submit', [GuestTheoryController::class, 'submitExam'])->name('theory.exams.submit');
        });
        Route::post('/theory/exams', [GuestTheoryController::class, 'startExam'])->middleware('throttle:app-guest-exam')->name('theory.exams.start');
        Route::post('/leads', [GuestController::class, 'storeLead'])->middleware('throttle:lead')->name('leads');
    });

    // Tệp mở bằng đường dẫn ký có hạn, vì thẻ ảnh không gửi được token.
    Route::middleware(['signed:relative', 'throttle:app'])->group(function () {
        Route::get('/files/questions/{number}', [FileController::class, 'question'])->whereNumber('number')->name('files.question');
        Route::get('/files/documents/{document}', [FileController::class, 'document'])->whereNumber('document')->name('files.document');
    });

    Route::middleware(['auth:sanctum', EnsureAppRole::class, 'throttle:app'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::delete('/me', [AuthController::class, 'destroy'])->middleware('throttle:app-delete')->name('me.destroy');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('logout');
        Route::put('/auth/password', [AuthController::class, 'changePassword'])->name('password');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::prefix('student')->name('student.')->middleware(EnsureAppRole::class.':student')->group(function () {
            Route::get('/home', [StudentController::class, 'home'])->name('home');
            Route::get('/progress', [StudentController::class, 'progress'])->name('progress');
            Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
            Route::put('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');
            Route::post('/documents', [StudentController::class, 'uploadDocument'])->name('documents.store');
            Route::get('/tuition', [StudentController::class, 'tuition'])->name('tuition');
            Route::get('/exams', [StudentController::class, 'exams'])->name('exams');
            Route::get('/tips', [StudentController::class, 'tips'])->name('tips');

            Route::get('/sessions', [BookingController::class, 'sessions'])->name('sessions');
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings');
            Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::get('/bookings/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
            Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking')->name('bookings.cancel');
            Route::post('/bookings/{booking}/review', [BookingController::class, 'review'])->whereNumber('booking')->name('bookings.review');

            Route::get('/theory', [TheoryController::class, 'overview'])->name('theory');
            Route::get('/theory/questions', [TheoryController::class, 'questions'])->name('theory.questions');
            Route::post('/theory/answers', [TheoryController::class, 'answer'])->name('theory.answer');
            Route::get('/theory/exams', [TheoryController::class, 'exams'])->name('theory.exams');
            Route::post('/theory/exams', [TheoryController::class, 'startExam'])->name('theory.exams.start');
            Route::get('/theory/exams/{exam}', [TheoryController::class, 'showExam'])->whereNumber('exam')->name('theory.exams.show');
            Route::post('/theory/exams/{exam}/submit', [TheoryController::class, 'submitExam'])->whereNumber('exam')->name('theory.exams.submit');
        });

        Route::prefix('teacher')->name('teacher.')->middleware(EnsureAppRole::class.':teacher')->group(function () {
            Route::get('/profile', [TeacherController::class, 'profile'])->name('profile');
            Route::put('/profile', [TeacherController::class, 'updateProfile'])->name('profile.update');

            Route::middleware(EnsureAppRole::class.':teacher,approved')->group(function () {
                Route::get('/dashboard', [TeacherController::class, 'dashboard'])->name('dashboard');
                Route::get('/students', [TeacherController::class, 'students'])->name('students');
                Route::get('/reviews', [TeacherController::class, 'reviews'])->name('reviews');
                Route::post('/reviews/{review}/report', [TeacherController::class, 'reportReview'])->whereNumber('review')->name('reviews.report');

                Route::get('/sessions', [TeacherSessionController::class, 'index'])->name('sessions');
                Route::post('/sessions', [TeacherSessionController::class, 'store'])->name('sessions.store');
                Route::get('/session-students', [TeacherSessionController::class, 'candidates'])->name('sessions.candidates');
                Route::get('/sessions/{session}', [TeacherSessionController::class, 'show'])->whereNumber('session')->name('sessions.show');
                Route::post('/sessions/{session}/students', [TeacherSessionController::class, 'assign'])->whereNumber('session')->name('sessions.assign');
                Route::post('/sessions/{session}/attendance', [TeacherSessionController::class, 'attendance'])->whereNumber('session')->name('sessions.attendance');
                Route::post('/sessions/{session}/finish', [TeacherSessionController::class, 'finish'])->whereNumber('session')->name('sessions.finish');
                Route::post('/sessions/{session}/cancel', [TeacherSessionController::class, 'cancel'])->whereNumber('session')->name('sessions.cancel');

                Route::get('/bookings/{booking}', [TeacherBookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
                Route::post('/bookings/{booking}/confirm', [TeacherBookingController::class, 'confirm'])->whereNumber('booking')->name('bookings.confirm');
                Route::post('/bookings/{booking}/reject', [TeacherBookingController::class, 'reject'])->whereNumber('booking')->name('bookings.reject');
                Route::post('/bookings/{booking}/results', [TeacherBookingController::class, 'record'])->whereNumber('booking')->name('bookings.record');

                Route::get('/exams', [TeacherExamController::class, 'index'])->name('exams');
                Route::post('/exams', [TeacherExamController::class, 'store'])->name('exams.store');
                Route::get('/exams/{exam}/candidates', [TeacherExamController::class, 'candidates'])->whereNumber('exam')->name('exams.candidates');
                Route::post('/exams/{exam}/students', [TeacherExamController::class, 'addStudent'])->whereNumber('exam')->name('exams.students');

                // Giáo viên dạy chỉ xem được thông tin trường, sửa thì cần quyền điều hành ở nhóm dưới.
                Route::get('/school', [SchoolManagerController::class, 'show'])->name('school.show');
            });

            // Giáo viên điều hành: chỉ trong trường của mình.
            Route::prefix('school')->name('school.')->middleware(EnsureAppRole::class.':teacher,manager')->group(function () {
                Route::put('/', [SchoolManagerController::class, 'update'])->name('update');
                Route::get('/provinces', [SchoolManagerController::class, 'provinces'])->name('provinces');
                Route::get('/wards', [SchoolManagerController::class, 'wards'])->name('wards');
                Route::get('/courses', [SchoolManagerController::class, 'courses'])->name('courses');
                Route::post('/courses', [SchoolManagerController::class, 'storeCourse'])->name('courses.store');
                Route::put('/courses/{course}', [SchoolManagerController::class, 'updateCourse'])->whereNumber('course')->name('courses.update');
                Route::get('/students', [SchoolManagerController::class, 'students'])->name('students');
                Route::put('/students/{student}', [SchoolManagerController::class, 'setupStudent'])->whereNumber('student')->name('students.setup');
                Route::get('/teachers', [SchoolManagerController::class, 'teachers'])->name('teachers');
                Route::put('/teachers/{teacher}/status', [SchoolManagerController::class, 'reviewTeacher'])->whereNumber('teacher')->name('teachers.status');
            });
        });
    });
});
