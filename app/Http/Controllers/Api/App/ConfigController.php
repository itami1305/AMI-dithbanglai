<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Api\ApiController;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Support\AppSettings;
use Illuminate\Http\JsonResponse;

class ConfigController extends ApiController
{
    public function show(): JsonResponse
    {
        return $this->attempt('tải cấu hình app', fn () => $this->success(AppSettings::forApp()));
    }

    /** Danh sách trường và hạng cho form đăng ký giáo viên. */
    public function registrationOptions(): JsonResponse
    {
        return $this->attempt('tải danh sách trường', fn () => $this->success([
            'schools' => ExamSchool::query()->where('status', SchoolStatus::Active)->orderBy('name')->get(['id', 'name', 'province']),
            'license_classes' => LicenseClass::query()->where('is_active', true)->orderBy('sort_order')->get(['code', 'name']),
        ]));
    }
}
