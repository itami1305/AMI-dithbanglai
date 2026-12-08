@extends('layouts.app', [
    'title' => 'Thi thử lý thuyết 600 câu hỏi bằng lái xe',
    'description' => 'Ôn thi và thi thử lý thuyết lái xe trực tuyến theo bộ 600 câu hỏi, có câu điểm liệt, tính giờ và chấm điểm tự động cho các hạng A1, B1, B, C1, C, D, E.',
    'breadcrumbs' => ['Thi thử' => route('quiz.show')],
    'scripts' => ['resources/js/exam/main.js'],
])

@section('content')
<section class="py-12 bg-gray-50">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div id="exam-app" class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden"
             data-start="{{ route('quiz.start', [], false) }}" data-question="{{ route('quiz.question', [], false) }}"
             data-answer="{{ route('quiz.answer', [], false) }}" data-submit="{{ route('quiz.submit', [], false) }}">
            <div class="bg-red-gradient text-white p-6 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span id="exam-badge" class="text-xs uppercase font-bold tracking-wider bg-white/20 px-3 py-1 rounded-full">Bộ 600 câu hỏi – Cục CSGT</span>
                    <h1 id="exam-title" class="text-xl sm:text-2xl font-extrabold mt-2">Ôn Thi &amp; Thi Thử Lý Thuyết</h1>
                </div>
                <div id="timer-box" class="hidden bg-black/25 px-4 py-2 rounded-xl text-center">
                    <span class="text-xs block text-red-100">Thời gian còn lại</span>
                    <span id="exam-timer" class="font-mono text-xl font-bold">00:00</span>
                </div>
            </div>
            <p id="exam-error" role="alert" class="hidden mx-6 mt-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm px-4 py-3"></p>

            @include('pages.exam.setup')
            @include('pages.exam.quiz')
            @include('pages.exam.result')
        </div>
        <p class="mt-4 text-center"><a href="{{ route('critical.index') }}" class="text-red-700 font-semibold hover:underline">Xem 60 câu điểm liệt kèm đáp án</a></p>
        <p class="text-xs text-gray-400 mt-4 text-center">Cấu trúc đề thi thử theo Thông tư 108/2026/TT-BCA (áp dụng từ 01/03/2027). Câu hỏi và đáp án theo bộ 600 câu của Cục CSGT; bộ 250 câu (A1, A) và 300 câu (B1) theo Công văn 2262/CSGT-P5.</p>
    </div>
</section>

<template id="icon-correct"><x-icon name="circle-check" class="text-green-600 text-lg" /></template>
<template id="icon-wrong"><x-icon name="circle-xmark" class="text-red-600 text-lg" /></template>
<template id="icon-selected"><x-icon name="circle-dot" class="text-red-600 text-lg" /></template>
<template id="icon-trophy"><x-icon name="trophy" /></template>
<template id="icon-ban"><x-icon name="ban" /></template>
<template id="icon-fail"><x-icon name="circle-xmark" /></template>
@endsection
