<div class="ami-container pt-3 md:pt-0">
    <section class="ami-banner md:min-h-[340px]" aria-labelledby="home-hero-title">
        <div class="ami-banner__mark hidden md:block" aria-hidden="true">{{ str_repeat('AMI ', 160) }}</div>
        <div class="ami-banner__stripe" aria-hidden="true"></div>
        <div class="ami-banner__photo">
            <img src="{{ asset('images/hero-640.webp') }}"
                 srcset="{{ asset('images/hero-640.webp') }} 640w, {{ asset('images/hero-1120.webp') }} 1120w"
                 sizes="(min-width: 768px) 540px, 100vw" width="1120" height="625" fetchpriority="high"
                 alt="Học thực hành lái xe ô tô cùng AMI">
        </div>

        <div class="relative z-10 px-5 py-7 md:px-8 md:py-8 lg:px-10 lg:py-10 md:w-[58%]">
            <p class="flex items-baseline gap-3 font-black leading-none">
                <span class="text-5xl lg:text-7xl">+600</span>
                <span class="text-lg lg:text-3xl uppercase">câu hỏi<br><span class="text-sm lg:text-base font-bold normal-case">( Bộ đề sát hạch mới nhất )</span></span>
            </p>
            <h1 id="home-hero-title" class="mt-4 text-2xl md:text-3xl lg:text-[40px] font-black uppercase leading-tight">An tâm cầm lái<br>cùng AMI</h1>
            <ul class="ami-banner__lines mt-4 space-y-1.5 text-sm lg:text-lg">
                <li>Học phí trọn gói, minh bạch</li>
                <li>Tự chọn lịch học cả Thứ 7 &amp; CN</li>
                <li>Thi thử online, chấm điểm tự động</li>
            </ul>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('courses.index') }}" class="ami-btn-dark">Đăng ký học</a>
                <a href="{{ route('quiz.show') }}" class="inline-block rounded-lg border-2 border-white px-5 py-2 font-bold hover:bg-white/15">Thi thử ngay</a>
            </div>
        </div>
    </section>
</div>
