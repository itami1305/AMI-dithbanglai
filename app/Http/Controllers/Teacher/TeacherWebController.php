<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Admin\App\AppAdminController;
use App\Models\AppAccount;
use App\Models\Teacher;
use Illuminate\Support\Facades\Auth;

/** Phần dùng chung của trang quản trị dành cho giáo viên; tuyến đã qua auth:teacher và EnsureTeacherWeb. */
abstract class TeacherWebController extends AppAdminController
{
    protected function account(): AppAccount
    {
        return Auth::guard('teacher')->user();
    }

    protected function teacher(): Teacher
    {
        return $this->account()->teacher;
    }
}
