<?php

use App\Http\Controllers\Teacher\AuthController;
use App\Http\Controllers\Teacher\CourseController;
use App\Http\Controllers\Teacher\SchoolController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\Teacher\TeacherController;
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
    });

    Route::middleware(['auth:teacher', EnsureTeacherWeb::class.':manager'])->group(function () {
        Route::get('/truong/sua', [SchoolController::class, 'edit'])->name('school.edit');
        Route::put('/truong', [SchoolController::class, 'update'])->name('school.update');

        Route::get('/khoa', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/khoa/tao', [CourseController::class, 'create'])->name('courses.create');
        Route::post('/khoa', [CourseController::class, 'store'])->name('courses.store');
        Route::get('/khoa/{course}', [CourseController::class, 'edit'])->whereNumber('course')->name('courses.edit');
        Route::put('/khoa/{course}', [CourseController::class, 'update'])->whereNumber('course')->name('courses.update');

        Route::get('/doi-ngu', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/doi-ngu/{teacher}', [TeacherController::class, 'show'])->whereNumber('teacher')->name('teachers.show');
        Route::put('/doi-ngu/{teacher}/duyet', [TeacherController::class, 'review'])->whereNumber('teacher')->name('teachers.review');

        Route::get('/hoc-vien/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
        Route::put('/hoc-vien/{student}/ghi-danh', [StudentController::class, 'setup'])->whereNumber('student')->name('students.setup');
    });
});
