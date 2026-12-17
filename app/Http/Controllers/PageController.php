<?php

namespace App\Http\Controllers;

use App\Enums\VideoKind;
use App\Models\ExamSchool;
use App\Models\Tip;
use App\Models\Video;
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
                'introVideos' => Video::query()->shown(VideoKind::Intro)->get(),
                'tipVideos' => Video::query()->shown(VideoKind::Tip)->get(),
            ]);
        });
    }

    public function tips()
    {
        return $this->tryAction('tải trang mẹo thi', function () {
            return view('pages.tips', [
                'tips' => Tip::query()->shown()->get(),
                'tipVideos' => Video::query()->shown(VideoKind::Tip)->get(),
            ]);
        });
    }

    public function contact()
    {
        return $this->tryAction('tải trang liên hệ', function () {
            return view('pages.contact');
        });
    }

    public function privacy()
    {
        return $this->tryAction('tải trang chính sách bảo mật', fn () => view('pages.privacy'));
    }

    public function accountDeletion()
    {
        return $this->tryAction('tải trang xóa tài khoản', fn () => view('pages.account-deletion'));
    }
}
