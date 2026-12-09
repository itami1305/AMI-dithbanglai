<?php

namespace App\Http\Controllers;

use App\Models\ExamSchool;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home(Request $request)
    {
        $province = $request->query('tinh');
        $province = is_string($province) ? trim($province) : '';

        return view('pages.home', [
            'provinces' => ExamSchool::query()->distinct()->orderBy('province')->pluck('province'),
            'selectedProvince' => $province,
            'schools' => $province !== '' ? ExamSchool::query()->where('province', $province)->orderBy('name')->get() : collect(),
        ]);
    }

    public function tips()
    {
        return view('pages.tips');
    }

    public function contact()
    {
        return view('pages.contact');
    }
}
