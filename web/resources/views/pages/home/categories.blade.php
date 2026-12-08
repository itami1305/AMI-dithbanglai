@php
    $cards = [
        ['icon' => 'motorcycle', 'title' => 'Hạng A1, A', 'text' => 'Bằng lái xe mô tô 2 bánh', 'route' => 'courses.index', 'featured' => false],
        ['icon' => 'car', 'title' => 'Hạng B (Số tự động & Sàn)', 'text' => 'Ô tô chở người đến 8 chỗ', 'route' => 'courses.index', 'featured' => true],
        ['icon' => 'truck', 'title' => 'Hạng C1, C, D', 'text' => 'Xe tải & xe khách chuyên nghiệp', 'route' => 'courses.index', 'featured' => false],
        ['icon' => 'file-lines', 'title' => 'Ôn Tập 600 Câu Hỏi', 'text' => 'Bộ đề chuẩn Bộ GTVT / BCA', 'route' => 'quiz.show', 'featured' => false],
    ];
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-16 relative z-20">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach ($cards as $card)
            <a href="{{ route($card['route']) }}" @class([
                'block rounded-2xl p-6 text-center card-hover group',
                'bg-red-gradient text-white shadow-xl scale-[1.02]' => $card['featured'],
                'bg-white shadow-lg border border-gray-100' => ! $card['featured'],
            ])>
                <span @class([
                    'w-14 h-14 mx-auto mb-4 rounded-xl flex items-center justify-center text-2xl',
                    'bg-white/20 text-white' => $card['featured'],
                    'bg-red-50 text-red-600 group-hover:scale-110 transition' => ! $card['featured'],
                ])><x-icon :name="$card['icon']" /></span>
                <h2 @class(['font-bold text-lg', 'text-gray-900' => ! $card['featured']])>{{ $card['title'] }}</h2>
                <p @class(['text-xs mt-1', 'text-red-100' => $card['featured'], 'text-gray-500' => ! $card['featured']])>{{ $card['text'] }}</p>
            </a>
        @endforeach
    </div>
</div>
