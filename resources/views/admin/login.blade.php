<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><title>Đăng nhập quản trị — AMI</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body class="login-page">
    <main class="login-card panel">
        <div class="login-brand"><span class="brand-mark">AMI</span><span>AMI Admin<small>TRUNG TÂM QUẢN TRỊ</small></span></div>
        <h1>Chào mừng trở lại</h1><p>Đăng nhập để quản lý nội dung và dữ liệu website.</p>
        @if($errors->any())<div class="error-box" role="alert">{{ $errors->first() }}</div>@endif
        <form class="admin-form" method="post" action="{{ route('admin.login.submit') }}">@csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn" type="submit">Đăng nhập →</button>
        </form>
        <a class="login-back" href="{{ route('home') }}">← Quay lại website</a>
    </main>
</body>
</html>
