<?php

use App\Http\Controllers\Teacher\AuthController;
use App\Http\Controllers\Teacher\BookingController;
use App\Http\Controllers\Teacher\CourseController;
use App\Http\Controllers\Teacher\EventController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\GroupController;
use App\Http\Controllers\Teacher\ProfileController;
use App\Http\Controllers\Teacher\ReportController;
use App\Http\Controllers\Teacher\SchoolController;
use App\Http\Controllers\Teacher\SessionController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\Teacher\TeacherController;
use App\Http\Controllers\Teacher\TemplateController;
use App\Http\Controllers\Teacher\VehicleController;
use App\Http\Middleware\EnsureTeacherWeb;
use Illuminate\Support\Facades\Route;

// Trang quản trị dành cho giáo viên: đăng nhập bằng tài khoản app, chỉ thấy dữ liệu trường mình.
Route::prefix('giao-vien')->name('teacher.')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->middleware('throttle:app-login')->name('login.submit');

    Route::middleware(['auth:teacher', EnsureTeacherWeb::class])->group(function () {
        Route::get('/', [SchoolController::class, 'home'])->name('home');
        Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
        Route::get('/mat-khau', [AuthController::class, 'passwordForm'])->name('password');
        Route::put('/mat-khau', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
        Route::get('/truong', [SchoolController::class, 'show'])->name('school');
        Route::get('/hoc-vien', [StudentController::class, 'index'])->name('students.index');

        // Ca dạy: thao tác chỉ trên ca của mình, điều hành xem thêm ca của giáo viên khác trong trường.
        Route::get('/lich-day', [SessionController::class, 'index'])->name('sessions.index');
        Route::get('/lich-day/khai-ca', [SessionController::class, 'create'])->name('sessions.create');
        Route::post('/lich-day', [SessionController::class, 'store'])->name('sessions.store');
        Route::get('/lich-day/{session}', [SessionController::class, 'show'])->whereNumber('session')->name('sessions.show');
        Route::post('/lich-day/{session}/hoc-vien', [SessionController::class, 'assign'])->whereNumber('session')->name('sessions.assign');
        Route::post('/lich-day/{session}/diem-danh', [SessionController::class, 'attendance'])->whereNumber('session')->name('sessions.attendance');
        Route::post('/lich-day/{session}/ket-thuc', [SessionController::class, 'finish'])->whereNumber('session')->name('sessions.finish');
        Route::post('/lich-day/{session}/huy', [SessionController::class, 'cancel'])->whereNumber('session')->name('sessions.cancel');
        Route::get('/luot-dat/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
        Route::post('/luot-dat/{booking}/xac-nhan', [BookingController::class, 'confirm'])->whereNumber('booking')->name('bookings.confirm');
        Route::post('/luot-dat/{booking}/tu-choi', [BookingController::class, 'reject'])->whereNumber('booking')->name('bookings.reject');
        Route::post('/luot-dat/{booking}/ket-qua', [BookingController::class, 'record'])->whereNumber('booking')->name('bookings.record');

        Route::get('/ca-mau', [TemplateController::class, 'index'])->name('templates.index');
        Route::get('/ca-mau/tao', [TemplateController::class, 'create'])->name('templates.create');
        Route::post('/ca-mau', [TemplateController::class, 'store'])->name('templates.store');
        Route::post('/ca-mau/mo-ca', [TemplateController::class, 'generate'])->name('templates.generate');
        Route::get('/ca-mau/{template}', [TemplateController::class, 'edit'])->whereNumber('template')->name('templates.edit');
        Route::put('/ca-mau/{template}', [TemplateController::class, 'update'])->whereNumber('template')->name('templates.update');
        Route::delete('/ca-mau/{template}', [TemplateController::class, 'destroy'])->whereNumber('template')->name('templates.destroy');
        Route::post('/ngay-nghi', [TemplateController::class, 'storeDayOff'])->name('days-off.store');
        Route::delete('/ngay-nghi/{day}', [TemplateController::class, 'destroyDayOff'])->whereNumber('day')->name('days-off.destroy');

        Route::get('/ky-thi', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/ky-thi/tao', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/ky-thi', [ExamController::class, 'store'])->name('exams.store');
        Route::get('/ky-thi/{exam}', [ExamController::class, 'show'])->whereNumber('exam')->name('exams.show');
        Route::post('/ky-thi/{exam}/hoc-vien', [ExamController::class, 'addStudent'])->whereNumber('exam')->name('exams.students');
        Route::get('/ket-qua-thi', [ExamController::class, 'results'])->name('exam-results');

        Route::get('/bao-cao', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/bao-cao/tai-ve', [ReportController::class, 'export'])->middleware('throttle:20,1')->name('reports.export');

        Route::get('/ho-so', [ProfileController::class, 'show'])->name('profile');
        Route::put('/ho-so', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/danh-gia', [ProfileController::class, 'reviews'])->name('reviews.index');
        Route::get('/danh-gia/{review}/bao-cao', [ProfileController::class, 'reportForm'])->whereNumber('review')->name('reviews.report');
        Route::post('/danh-gia/{review}/bao-cao', [ProfileController::class, 'report'])->whereNumber('review')->name('reviews.report.store');
    });

    Route::middleware(['auth:teacher', EnsureTeacherWeb::class.':manager'])->group(function () {
        Route::get('/truong/sua', [SchoolController::class, 'edit'])->name('school.edit');
        Route::put('/truong', [SchoolController::class, 'update'])->name('school.update');

        Route::get('/khoa', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/khoa/tao', [CourseController::class, 'create'])->name('courses.create');
        Route::post('/khoa', [CourseController::class, 'store'])->name('courses.store');
        Route::get('/khoa/{course}', [CourseController::class, 'edit'])->whereNumber('course')->name('courses.edit');
        Route::put('/khoa/{course}', [CourseController::class, 'update'])->whereNumber('course')->name('courses.update');

        Route::get('/khoa/{course}/lop', [GroupController::class, 'index'])->whereNumber('course')->name('groups.index');
        Route::get('/khoa/{course}/lop/tao', [GroupController::class, 'create'])->whereNumber('course')->name('groups.create');
        Route::post('/khoa/{course}/lop', [GroupController::class, 'store'])->whereNumber('course')->name('groups.store');
        Route::put('/khoa/{course}/lop/hoc-vien', [GroupController::class, 'assign'])->whereNumber('course')->name('groups.assign');
        Route::get('/khoa/{course}/lop/{group}', [GroupController::class, 'edit'])->whereNumber(['course', 'group'])->name('groups.edit');
        Route::put('/khoa/{course}/lop/{group}', [GroupController::class, 'update'])->whereNumber(['course', 'group'])->name('groups.update');
        Route::delete('/khoa/{course}/lop/{group}', [GroupController::class, 'destroy'])->whereNumber(['course', 'group'])->name('groups.destroy');

        Route::get('/doi-ngu', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/doi-ngu/{teacher}', [TeacherController::class, 'show'])->whereNumber('teacher')->name('teachers.show');
        Route::put('/doi-ngu/{teacher}/duyet', [TeacherController::class, 'review'])->whereNumber('teacher')->name('teachers.review');
        Route::put('/doi-ngu/{teacher}/giay-phep', [TeacherController::class, 'permit'])->whereNumber('teacher')->name('teachers.permit');

        Route::get('/xe', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/xe/tao', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/xe', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/xe/{vehicle}', [VehicleController::class, 'edit'])->whereNumber('vehicle')->name('vehicles.edit');
        Route::put('/xe/{vehicle}', [VehicleController::class, 'update'])->whereNumber('vehicle')->name('vehicles.update');

        Route::get('/hoc-vien/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
        Route::put('/hoc-vien/{student}/ghi-danh', [StudentController::class, 'setup'])->whereNumber('student')->name('students.setup');

        // {kind} là chay-chip hoặc thi-tot-nghiep (App\Enums\SchoolEventKind).
        Route::prefix('to-chuc/{kind}')->name('events.')->whereNumber(['event', 'entry'])->group(function () {
            Route::get('/', [EventController::class, 'index'])->name('index');
            Route::get('/tao', [EventController::class, 'create'])->name('create');
            Route::post('/', [EventController::class, 'store'])->name('store');
            Route::get('/{event}', [EventController::class, 'show'])->name('show');
            Route::get('/{event}/sua', [EventController::class, 'edit'])->name('edit');
            Route::put('/{event}', [EventController::class, 'update'])->name('update');
            Route::post('/{event}/hoc-vien', [EventController::class, 'addStudents'])->name('students.store');
            Route::delete('/{event}/hoc-vien/{entry}', [EventController::class, 'removeStudent'])->name('students.destroy');
            Route::put('/{event}/ket-qua', [EventController::class, 'results'])->name('results');
            Route::post('/{event}/huy', [EventController::class, 'cancel'])->name('cancel');
        });
    });
});
