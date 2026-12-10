@php
    $cards = [
        ['icon' => 'motorcycle', 'title' => 'Hạng A1, A', 'text' => 'Bằng lái xe mô tô 2 bánh', 'route' => 'courses.index'],
        ['icon' => 'car', 'title' => 'Hạng B', 'text' => 'Ô tô số tự động & số sàn đến 8 chỗ', 'route' => 'courses.index'],
        ['icon' => 'truck', 'title' => 'Hạng C1, C, D', 'text' => 'Xe tải & xe khách chuyên nghiệp', 'route' => 'courses.index'],
        ['icon' => 'file-lines', 'title' => 'Ôn 600 câu', 'text' => 'Bộ đề chuẩn, chấm điểm tự động', 'route' => 'quiz.show'],
    ];
@endphp
<section class="ami-container pb-10" aria-labelledby="home-courses-title">
    <h2 id="home-courses-title" class="ami-title">1) Khóa học &amp; hạng bằng</h2>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        @foreach ($cards as $card)
            <a href="{{ route($card['route']) }}" class="ami-card flex flex-col">
                <div class="flex flex-1 flex-col items-center justify-center px-3 py-6 text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-red-50 text-3xl text-[#ad0909]"><x-icon :name="$card['icon']" /></span>
                    <p class="mt-3 text-xs sm:text-sm text-gray-600">{{ $card['text'] }}</p>
                </div>
                <h3 class="ami-card__foot justify-center text-center text-sm sm:text-[15px]">{{ $card['title'] }}</h3>
            </a>
        @endforeach
    </div>
</section>
