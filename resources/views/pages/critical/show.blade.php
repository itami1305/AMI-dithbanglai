@php
    $answer = $question['options'][$question['correct']];
    $heading = 'Câu '.$question['id'].': '.\Illuminate\Support\Str::limit($question['q'], 55);
@endphp
@extends('layouts.app', [
    'title' => $heading.' – Đáp án',
    'description' => \Illuminate\Support\Str::limit('Câu điểm liệt số '.$question['id'].'. Đáp án đúng: '.\Illuminate\Support\Str::after($answer, '. '), 155),
    'breadcrumbs' => ['Câu điểm liệt' => route('critical.index'), 'Câu '.$question['id'] => route('critical.show', $question['slug'])],
    // Bản nháp chưa duyệt thì không cho Google lập chỉ mục.
    'index' => $explanationMode !== 'draft',
])

@section('content')
<section class="py-10 bg-gray-50">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('critical.index') }}" class="text-red-700 font-semibold hover:underline"><x-icon name="arrow-left" class="mr-2" />Tất cả {{ $total }} câu điểm liệt</a>

        <article class="mt-5 bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="bg-red-100 text-red-700 font-bold px-3 py-1 rounded-full"><x-icon name="circle-exclamation" class="mr-1" /> Câu điểm liệt {{ $position }}/{{ $total }}</span>
                <span class="text-gray-500">Câu số {{ $question['id'] }}/600 · Điểm liệt hạng {{ implode(' · ', $question['classes']) }}</span>
            </div>

            <h1 class="mt-4 text-lg sm:text-xl font-bold text-gray-900 leading-relaxed">{{ $question['q'] }}</h1>

            <ul class="mt-5 space-y-3">
                @foreach ($question['options'] as $i => $option)
                    <li @class([
                        'p-4 rounded-xl border-2 text-sm sm:text-base flex items-center justify-between gap-3',
                        'border-green-600 bg-green-50 text-green-900 font-bold' => $i === $question['correct'],
                        'border-gray-200 text-gray-800' => $i !== $question['correct'],
                    ])>
                        <span>{{ $option }}</span>
                        @if ($i === $question['correct'])<x-icon name="circle-check" class="text-green-600 text-lg" />@endif
                    </li>
                @endforeach
            </ul>

            <p class="mt-5 font-semibold text-green-700">Đáp án đúng: {{ $answer }}</p>

            @if ($explanationMode !== 'hidden' && $question['explanation'])
                <div class="mt-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900 leading-relaxed">
                    <h2 class="font-bold mb-1"><x-icon name="lightbulb" class="text-amber-500 mr-1" /> Giải thích</h2>
                    <p>{{ $question['explanation'] }}</p>
                    @if ($explanationMode === 'draft')
                        <p class="mt-2 font-bold text-red-700">Bản nháp – chưa duyệt.</p>
                    @endif
                </div>
            @endif
        </article>

        <nav aria-label="Chuyển câu" class="mt-5 flex justify-between gap-3">
            @if ($previous)
                <a rel="prev" href="{{ route('critical.show', $previous['slug']) }}" class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 font-semibold hover:bg-gray-50"><x-icon name="arrow-left" class="mr-2" />Câu {{ $previous['id'] }}</a>
            @else
                <span></span>
            @endif
            @if ($next)
                <a rel="next" href="{{ route('critical.show', $next['slug']) }}" class="px-5 py-2.5 rounded-xl bg-gray-900 text-white font-semibold hover:bg-gray-800">Câu {{ $next['id'] }}<x-icon name="arrow-right" class="ml-2" /></a>
            @endif
        </nav>

        <div class="mt-8 rounded-2xl border border-red-100 bg-red-50 p-6 text-center">
            <p class="font-bold text-gray-900">Luyện đủ bộ câu hỏi theo hạng bằng của bạn</p>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                <a href="{{ route('quiz.show') }}" class="rounded-full bg-red-700 text-white font-semibold px-5 py-3">Thi thử ngay</a>
                <a href="{{ route('contact') }}" data-open-modal="contact-modal" class="rounded-full border border-red-700 text-red-700 font-semibold px-5 py-3">Hỏi tư vấn khóa học</a>
            </div>
        </div>
    </div>
</section>
@endsection
