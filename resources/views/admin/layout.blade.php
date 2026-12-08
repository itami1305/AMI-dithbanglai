@php
    $groups = [
        ['label' => 'Nội dung website', 'icon' => '▣', 'items' => ['site', 'courses', 'packages', 'schedules']],
        ['label' => 'Đào tạo & sát hạch', 'icon' => '◈', 'items' => ['classes', 'sets', 'chapters']],
    ];
    $section = request()->route('section');
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Quản trị') — AMI</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body>
<input id="admin-menu" class="mobile-toggle" type="checkbox" aria-label="Hiện thanh điều hướng">
<div class="admin-shell">
    <label for="admin-menu" class="sidebar-backdrop" aria-label="Đóng thanh điều hướng"></label>
    <aside class="sidebar" aria-label="Điều hướng quản trị">
        <a class="brand" href="{{ route('admin.dashboard') }}"><span class="brand-mark">AMI</span><span>AMI Admin<small>TRUNG TÂM QUẢN TRỊ</small></span></a>
        <nav class="sidebar-nav" aria-label="Các module">
            <div class="sidebar-label">Điều hướng</div>
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span class="nav-icon">⌂</span>Tổng quan</a>
            <div class="sidebar-label">Quản lý</div>
            @foreach ($groups as $group)
                @php($selected = in_array($section, $group['items'], true))
                <details @class(['active' => $selected]) @if($selected) open @endif>
                    <summary><span class="nav-icon">{{ $group['icon'] }}</span>{{ $group['label'] }}</summary>
                    <div class="subnav">
                        @foreach ($group['items'] as $key)
                            <a class="nav-link {{ $section === $key ? 'active' : '' }}" href="{{ route('admin.content.index', $key) }}" @if($section === $key) aria-current="page" @endif>{{ config("admin.{$key}.label") }}</a>
                        @endforeach
                    </div>
                </details>
            @endforeach
            <a class="nav-link {{ request()->routeIs('admin.questions.*') ? 'active' : '' }}" href="{{ route('admin.questions.index') }}" @if(request()->routeIs('admin.questions.*')) aria-current="page" @endif><span class="nav-icon">☷</span>Câu hỏi</a>
            <a class="nav-link {{ request()->routeIs('admin.leads.*') ? 'active' : '' }}" href="{{ route('admin.leads.index') }}" @if(request()->routeIs('admin.leads.*')) aria-current="page" @endif><span class="nav-icon">✉</span>Đăng ký tư vấn</a>
            <div class="sidebar-label">Hệ thống</div>
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><span class="nav-icon">♙</span>Tài khoản quản trị</a>
        </nav>
        <div class="sidebar-footer">
            <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener"><span class="nav-icon">↗</span>Xem website</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="logout" type="submit">Đăng xuất</button></form>
        </div>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <label for="admin-menu" class="mobile-menu-button">☰ <span>Menu</span></label>
            <div class="topbar-title">Trang quản trị <strong>@yield('title', 'Tổng quan')</strong></div>
            <a href="{{ route('home') }}" target="_blank" rel="noopener">Xem web ↗</a>
        </header>
        <div class="content-wrap"><main class="panel">
            @if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
            @yield('content')
        </main></div>
    </div>
</div>
</body>
</html>
