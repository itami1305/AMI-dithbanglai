<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><title>Đăng nhập giáo viên - AMI Trường</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-demo.css') }}?v={{ filemtime(public_path('admin-demo.css')) }}">
</head>
<body class="login-page">
    <main class="card login-card">
        <x-admin.brand title="AMI TRƯỜNG" />
        <h1>Đăng nhập giáo viên</h1><p class="muted">Dùng số điện thoại và mật khẩu của tài khoản giáo viên trên app AMI.</p>
        @if($errors->any())<div class="error-box" role="alert">{{ $errors->first() }}</div>@elseif(session('system_error'))<div class="error-box" role="alert">{{ session('system_error') }}</div>@endif
        <form class="admin-form" method="post" action="{{ route('teacher.login.submit') }}">@csrf
            <label>Số điện thoại<input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" autocomplete="username" required autofocus></label>
            <label>Mật khẩu<input type="password" name="password" maxlength="100" autocomplete="current-password" required></label>
            <button class="btn" type="submit">Đăng nhập →</button>
        </form>
        <p class="muted login-help">Quên mật khẩu: liên hệ AMI{{ config('site.hotline') ? ' theo số '.config('site.hotline') : '' }} để được đặt lại.</p>
        <a class="login-back" href="{{ route('home') }}">← Quay lại website</a>
    </main>
</body>
</html>
