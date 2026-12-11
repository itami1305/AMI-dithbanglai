@php
    // Bố cục header đồng bộ với sodepami.vn: thanh thông tin xám, hàng biểu tượng thương hiệu, thanh menu tối.
    $brands = [
        ['route' => 'courses.index', 'active' => 'courses.*', 'icon' => 'graduation-cap', 'label' => 'Khóa học'],
        ['route' => 'schedule', 'active' => 'schedule', 'icon' => 'calendar-days', 'label' => 'Lịch thi'],
        ['route' => 'schools', 'active' => 'schools', 'icon' => 'location-dot', 'label' => 'Trường thi'],
        ['route' => 'quiz.show', 'active' => 'quiz.*', 'icon' => 'clipboard-check', 'label' => 'Thi thử'],
    ];
    $menu = [
        ['route' => 'courses.index', 'active' => 'courses.*', 'label' => 'Khóa học'],
        ['route' => 'schedule', 'active' => 'schedule', 'label' => 'Lịch thi'],
        ['route' => 'schools', 'active' => 'schools', 'label' => 'Trường thi'],
        ['route' => 'quiz.show', 'active' => 'quiz.*', 'label' => 'Thi thử 600 câu'],
        ['route' => 'critical.index', 'active' => 'critical.*', 'label' => '60 câu điểm liệt'],
        ['route' => 'tips', 'active' => 'tips', 'label' => 'Mẹo thi'],
        ['route' => 'home', 'fragment' => 'video', 'active' => null, 'label' => 'Video giới thiệu'],
        ['route' => 'contact', 'active' => 'contact', 'label' => 'Liên hệ'],
    ];
    foreach ($menu as $i => $item) {
        $menu[$i]['href'] = route($item['route']).(isset($item['fragment']) ? '#'.$item['fragment'] : '');
        $menu[$i]['current'] = $item['active'] !== null && request()->routeIs($item['active']);
    }
    $hotline = config('site.hotline');
    $logo = asset(config('site.header_logo') ?: 'images/logo-ami.webp');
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
                <img src="{{ $logo }}" alt="{{ config('site.name') }}" class="ami-brand__logo">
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
            <li><a href="{{ $item['href'] }}" @class(['is-active' => $item['current']]) @if ($item['current']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
        @endforeach
    </ul>
</nav>

{{-- Mobile: thanh điều hướng dưới luôn hiển thị, nút "Menu" mở ngăn kéo danh mục. --}}
<nav aria-label="Điều hướng nhanh" class="ami-bottom-nav md:hidden">
    <button type="button" data-open-modal="mobile-menu" aria-controls="mobile-menu" class="ami-bottom-nav__item">
        <x-icon name="bars" class="ami-bottom-nav__icon" /><span>Menu</span>
    </button>
    <a href="tel:{{ preg_replace('/\D/', '', $hotline) }}" class="ami-bottom-nav__item">
        <x-icon name="phone" class="ami-bottom-nav__icon ami-ring" /><span>Hotline</span>
    </a>
    <a href="{{ config('site.zalo') }}" target="_blank" rel="noopener" class="ami-bottom-nav__item">
        <span class="ami-bottom-nav__zalo" aria-hidden="true">Zalo</span><span>Zalo</span>
    </a>
    <a href="{{ route('home') }}#video" class="ami-bottom-nav__item">
        <x-icon name="video" class="ami-bottom-nav__icon" /><span>Video</span>
    </a>
</nav>

<div id="mobile-menu" data-modal class="ami-drawer hidden md:hidden" role="dialog" aria-modal="true" aria-label="Danh mục">
    <div class="ami-drawer__panel">
        <div class="ami-drawer__head">
            <img src="{{ $logo }}" alt="{{ config('site.name') }}" class="ami-drawer__logo">
            <button type="button" data-close-modal class="ami-drawer__close" aria-label="Đóng danh mục"><x-icon name="xmark" /></button>
        </div>
        <ul class="ami-drawer__list">
            <li><a href="{{ route('home') }}" data-close-modal @class(['is-active' => request()->routeIs('home')])>Trang chủ</a></li>
            @foreach ($menu as $item)
                <li><a href="{{ $item['href'] }}" data-close-modal @class(['is-active' => $item['current']]) @if ($item['current']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
        <a href="tel:{{ preg_replace('/\D/', '', $hotline) }}" class="ami-drawer__hotline"><x-icon name="phone" /> Hotline: {{ $hotline }}</a>
    </div>
</div>
