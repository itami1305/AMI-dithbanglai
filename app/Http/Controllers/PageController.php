<?php

namespace App\Http\Controllers;

use App\Models\ExamSchedule;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home', [
            'provinces' => ExamSchedule::query()->distinct()->pluck('province')->sort()->values(),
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
