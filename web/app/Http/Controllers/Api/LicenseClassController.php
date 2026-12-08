<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\LicenseClassResource;
use App\Models\LicenseClass;
use Illuminate\Http\JsonResponse;

class LicenseClassController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->attempt('tải danh sách hạng bằng', fn () => LicenseClassResource::collection(
            LicenseClass::where('is_active', true)->orderBy('sort_order')->get(),
        )->response());
    }
}
