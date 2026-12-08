@extends('layouts.app', [
    'title' => $total.' câu điểm liệt thi lý thuyết lái xe kèm đáp án',
    'description' => 'Danh sách '.$total.' câu hỏi điểm liệt trong bộ 600 câu sát hạch lái xe, có đáp án đúng cho từng câu. Sai một câu điểm liệt là trượt.',
    'breadcrumbs' => ['Câu điểm liệt' => route('critical.index')],
])

@section('content')
<section class="py-12 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold text-gray-900">{{ $total }} câu điểm liệt thi lý thuyết lái xe</h1>
        <p class="mt-3 text-gray-600">Trả lời sai hoặc bỏ trống câu điểm liệt trong đề thi là trượt ngay, dù tổng số câu đúng có đủ. Bấm vào từng câu để xem đáp án.</p>
        <a href="{{ route('quiz.show') }}" class="inline-block mt-5 px-6 py-3 rounded-full bg-red-gradient text-white font-bold shadow-md hover:opacity-95">Vào thi thử</a>

        @foreach ($groups as $chapter => $questions)
            <h2 class="mt-10 mb-4 text-xl font-bold text-gray-900">{{ $chapters[$chapter] }} ({{ $questions->count() }} câu)</h2>
            <ul class="bg-white rounded-2xl border border-gray-100 shadow-sm divide-y divide-gray-100">
                @foreach ($questions as $question)
                    <li>
                        <a href="{{ route('critical.show', $question['slug']) }}" class="block p-4 hover:bg-red-50">
                            <span class="block text-sm font-bold text-red-600">Câu {{ $question['id'] }}</span>
                            <span class="block mt-1 text-gray-800">{{ $question['q'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>
</section>
@endsection
