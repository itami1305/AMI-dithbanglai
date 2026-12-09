<div class="relative bg-red-gradient-hero text-white overflow-hidden">
    <div class="absolute inset-0 opacity-15 pointer-events-none overflow-hidden">
        <x-icon name="triangle-exclamation" class="text-8xl absolute top-10 left-1/2 -rotate-12" />
        <x-icon name="ban" class="text-7xl absolute top-6 right-1/3" />
        <x-icon name="traffic-light" class="text-9xl absolute bottom-10 left-1/3" />
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-28 md:py-24 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center space-x-2 bg-white/15 backdrop-blur-sm px-4 py-1.5 rounded-full text-xs font-semibold tracking-wide uppercase">
                    <span class="w-2 h-2 rounded-full bg-yellow-400 animate-ping"></span>
                    <span>Chuẩn chương trình sát hạch mới nhất</span>
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight">Người bạn đồng hành <br/> An tâm cầm lái.</h1>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="#home-schools" class="bg-white text-red-700 font-bold px-7 py-3.5 rounded-full shadow-lg hover:bg-gray-100 transition transform hover:-translate-y-0.5">Xem các trường gần bạn</a>
                    <a href="{{ route('quiz.show') }}" class="border-2 border-white/80 text-white font-bold px-7 py-3.5 rounded-full hover:bg-white/15 transition">Thi thử</a>
                </div>
            </div>

            <div class="lg:col-span-5 relative">
                <div class="relative rounded-2xl overflow-hidden shadow-2xl border-4 border-white/20 bg-gray-900">
                    <img src="{{ asset('images/hero-640.webp') }}"
                         srcset="{{ asset('images/hero-640.webp') }} 640w, {{ asset('images/hero-1120.webp') }} 1120w"
                         sizes="(min-width: 1024px) 500px, 100vw" width="1120" height="625" fetchpriority="high"
                         alt="Học thực hành lái xe ô tô" class="w-full h-auto object-cover opacity-90">
                </div>
            </div>
        </div>
    </div>
</div>
