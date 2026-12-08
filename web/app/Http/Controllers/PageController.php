<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home', [
            'provinces' => collect(config('schedule'))->pluck('province')->unique()->sort()->values(),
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
