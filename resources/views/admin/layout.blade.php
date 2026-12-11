<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Tổng quan') - AMI Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-demo.css') }}?v={{ filemtime(public_path('admin-demo.css')) }}">
</head>
<body @class(['modal-page' => request()->boolean('modal')])>
    @unless(request()->boolean('modal'))<x-admin.sidebar />@endunless
    <main>
        @unless(request()->boolean('modal'))<button class="btn icon-btn mobile-menu" type="button" aria-label="Mở menu quản trị" aria-expanded="false"><x-admin.icon name="menu" /></button>@endunless
        @if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
        @if(session('system_error'))<div class="error-box" role="alert">{{ session('system_error') }}</div>@endif
        @yield('content')
    </main>
    <dialog id="admin-frame-dialog" class="frame-dialog" aria-label="Biểu mẫu quản trị"><div class="dialog-head"><h2>Chi tiết</h2><button class="btn gh" type="button" data-close>Đóng</button></div><iframe id="admin-frame" title="Biểu mẫu quản trị"></iframe></dialog>
    <script src="{{ asset('admin-demo.js') }}?v={{ filemtime(public_path('admin-demo.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
