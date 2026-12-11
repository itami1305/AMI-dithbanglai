<?php

namespace App\Http\Controllers;

use App\Models\ExamSchool;
use App\Support\VietnamAddress;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home(Request $request)
    {
        return $this->tryAction('tải trang chủ', function () use ($request) {
            $province = $request->query('tinh');
            $province = is_string($province) ? trim($province) : '';
            // Old links may carry a pre-merger or differently written name; use the current one.
            $province = VietnamAddress::provinceName(VietnamAddress::provinceCodeFromName($province)) ?? $province;

            return view('pages.home', [
                'provinces' => ExamSchool::query()->active()->whereNotNull('province')->distinct()->orderBy('province')->pluck('province'),
                'selectedProvince' => $province,
                'schools' => $province !== '' ? ExamSchool::query()->active()->where('province', $province)->orderBy('name')->get() : collect(),
            ]);
        });
    }

    public function tips()
    {
        return $this->tryAction('tải trang mẹo thi', function () {
            return view('pages.tips');
        });
    }

    public function contact()
    {
        return $this->tryAction('tải trang liên hệ', function () {
            return view('pages.contact');
        });
    }
}
