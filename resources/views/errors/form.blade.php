{{-- Shared page for errors raised while a form is submitted (413, 419). Also shown inside the admin iframe dialog, so it stays self-contained. --}}
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ asset('admin-demo.css') }}?v={{ filemtime(public_path('admin-demo.css')) }}">
</head>
<body class="modal-page">
    <main>
        <h1>@yield('title')</h1>
        <div class="error-box" role="alert">@yield('message')</div>
        <a class="btn" href="{{ url()->previous() }}">Quay lại form</a>
    </main>
</body>
</html>
