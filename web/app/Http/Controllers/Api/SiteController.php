<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class SiteController extends ApiController
{
    public function show(): JsonResponse
    {
        return $this->attempt('tải thông tin chung', function () {
            $settings = SiteSetting::all()->pluck('value', 'key');

            if ($settings->isEmpty()) {
                throw new ApiException(500, 'data_not_seeded', 'Chưa có thông tin chung trong database. Hãy chạy php artisan db:seed.');
            }

            return response()->json(['data' => $settings]);
        });
    }
}
