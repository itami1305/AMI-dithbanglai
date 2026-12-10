@php
    // Bố cục header đồng bộ với sodepami.vn: thanh thông tin xám, hàng biểu tượng thương hiệu, thanh menu tối.
    $brands = [
        ['route' => 'courses.index', 'active' => 'courses.*', 'icon' => 'graduation-cap', 'label' => 'Khóa học'],
        ['route' => 'schedule', 'active' => 'schedule', 'icon' => 'calendar-days', 'label' => 'Lịch thi'],
        ['route' => 'schools', 'active' => 'schools', 'icon' => 'location-dot', 'label' => 'Trường thi'],
        ['route' => 'quiz.show', 'active' => 'quiz.*', 'icon' => 'clipboard-check', 'label' => 'Thi thử'],
    ];
    $menu = [
        ['route' => 'home', 'active' => 'home', 'label' => 'Trang chủ'],
        ['route' => 'courses.index', 'active' => 'courses.*', 'label' => 'Khóa học'],
        ['route' => 'schedule', 'active' => 'schedule', 'label' => 'Lịch thi'],
        ['route' => 'schools', 'active' => 'schools', 'label' => 'Trường thi'],
        ['route' => 'quiz.show', 'active' => 'quiz.*', 'label' => 'Thi thử 600 câu'],
        ['route' => 'critical.index', 'active' => 'critical.*', 'label' => '60 câu điểm liệt'],
        ['route' => 'tips', 'active' => 'tips', 'label' => 'Mẹo thi'],
        ['route' => 'contact', 'active' => 'contact', 'label' => 'Liên hệ'],
    ];
    $hotline = config('site.hotline');
@endphp
<header class="ami-header">
    <div class="ami-topbar hidden lg:block">
        <div class="ami-container ami-topbar__in">
            <span><x-icon name="location-dot" class="ami-topbar__icon" />{{ config('site.company') }}</span>
            <span class="text-center"><x-icon name="clock" class="ami-topbar__icon" />{{ config('site.short_hours') }}</span>
            <span class="text-right">
                <a href="tel:{{ preg_replace('/\D/', '', $hotline) }}"><x-icon name="phone" class="ami-topbar__icon" />Hotline: {{ $hotline }}</a>
                <span class="mx-1 text-gray-400">|</span>
                <a href="{{ config('site.brand_url') }}" target="_blank" rel="noopener">Thương hiệu AMI</a>
            </span>
        </div>
    </div>

    <div class="ami-container">
        <nav aria-label="Danh mục chính" class="ami-brands">
            <a href="{{ route('home') }}" @class(['ami-brand', 'is-active' => request()->routeIs('home')])>
                <img src="{{ asset('images/logo-ami.webp') }}" alt="{{ config('site.name') }}" width="65" height="65" class="ami-brand__logo">
                <span class="ami-brand__text">Thương hiệu</span>
            </a>
            @foreach ($brands as $item)
                <a href="{{ route($item['route']) }}" @class(['ami-brand', 'is-active' => request()->routeIs($item['active'])])>
                    <span class="ami-brand__icon"><x-icon :name="$item['icon']" /></span>
                    <span class="ami-brand__text">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</header>

<nav aria-label="Điều hướng chính" class="ami-menu">
    <ul class="ami-container ami-menu__list">
        @foreach ($menu as $item)
            <li><a href="{{ route($item['route']) }}" @class(['is-active' => request()->routeIs($item['active'])]) @if (request()->routeIs($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a></li>
        @endforeach
    </ul>
</nav>
