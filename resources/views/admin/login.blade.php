<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><title>Đăng nhập - AMI Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-demo.css') }}?v={{ filemtime(public_path('admin-demo.css')) }}">
</head>
<body class="login-page">
    <main class="card login-card">
        <x-admin.brand />
        <h1>Chào mừng trở lại</h1><p class="muted">Đăng nhập để quản lý nội dung và dữ liệu website.</p>
        @if($errors->any())<div class="error-box" role="alert">{{ $errors->first() }}</div>@elseif(session('system_error'))<div class="error-box" role="alert">{{ session('system_error') }}</div>@endif
        <form class="admin-form" method="post" action="{{ route('admin.login.submit') }}">@csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn" type="submit">Đăng nhập →</button>
        </form>
        <a class="login-back" href="{{ route('home') }}">← Quay lại website</a>
    </main>
</body>
</html>
