@php
    $menu = [
        ['route' => 'courses.index', 'active' => 'courses.*', 'icon' => 'graduation-cap', 'label' => 'Khóa Học'],
        ['route' => 'schedule', 'active' => 'schedule', 'icon' => 'calendar-days', 'label' => 'Lịch Thi'],
        ['route' => 'quiz.show', 'active' => 'quiz.*', 'icon' => 'clipboard-check', 'label' => 'Thi Thử'],
    ];
@endphp
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-gray-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-2 h-20">
            <a href="{{ route('home') }}" aria-label="Về trang chủ" class="shrink-0">
                <img src="{{ asset('images/logo-ami.webp') }}" alt="{{ config('site.name') }}" width="60" height="60" class="h-[60px] w-[60px]">
            </a>

            <nav aria-label="Điều hướng chính" class="hidden md:flex items-center gap-6 text-[15px] font-medium text-gray-700">
                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}" @class(['nav-link hover:text-red-600 transition', 'active' => request()->routeIs($item['active'])])>
                        <x-icon :name="$item['icon']" class="mr-2" />{{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <nav aria-label="Điều hướng di động" class="md:hidden flex min-w-0 flex-1 justify-end text-[11px] font-medium text-gray-700">
                @foreach ($menu as $item)
                    <div class="mobile-nav-item flex-1 text-center">
                        <a href="{{ route($item['route']) }}" @class(['nav-link block w-full rounded-lg px-1 py-1', 'active' => request()->routeIs($item['active'])])>
                            <x-icon :name="$item['icon']" class="block mx-auto text-2xl mb-1" />{{ $item['label'] }}
                        </a>
                    </div>
                @endforeach
            </nav>

            <a href="{{ route('courses.index') }}" class="hidden md:block bg-red-gradient text-white font-semibold text-sm px-6 py-2.5 rounded-full shadow-md hover:shadow-lg hover:opacity-95 transition transform active:scale-95">Đăng Ký Ngay</a>
        </div>
    </div>
</header>
