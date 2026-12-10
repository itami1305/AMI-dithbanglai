<section class="ami-container py-10" aria-labelledby="home-intro-title">
    <div class="grid gap-8 lg:grid-cols-5 lg:items-center">
        <div class="lg:col-span-2">
            <h2 id="home-intro-title" class="ami-title">AMI - Như vậy mới là bạn</h2>
            <p class="text-[15px] leading-relaxed text-gray-800">Ami trong tiếng Pháp có nghĩa là “người bạn”. Với {{ config('site.name') }}, đó là cam kết đồng hành cùng học viên từ buổi học lý thuyết đầu tiên đến ngày nhận bằng: tư vấn tận tâm, học phí rõ ràng và lộ trình ôn luyện sát với kỳ sát hạch.</p>
            <a href="{{ route('courses.index') }}" class="ami-btn-dark mt-5">Khám phá thêm</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-3 lg:col-span-3">
            @foreach (['180.000+' => 'Học viên đã tốt nghiệp', '98%' => 'Thi đậu ngay lần đầu', '63' => 'Sân tập liên kết'] as $number => $label)
                <div class="ami-stat rounded-xl bg-white px-4 py-3 shadow-sm sm:px-2 sm:py-5">
                    <div class="ami-stat__number">{{ $number }}</div>
                    <p class="text-sm font-bold text-gray-700 sm:mt-2">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
