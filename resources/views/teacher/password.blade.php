@extends('teacher.layout')
@section('title', 'Đổi mật khẩu')
@section('content')
<div class="top"><div><div class="eyebrow">Tài khoản {{ $account->phone }}</div><h1>Đổi mật khẩu</h1></div></div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card narrow-card"><p class="muted form-note">Mật khẩu này dùng chung cho app và trang web. Đổi xong thì app và các trình duyệt khác phải đăng nhập lại.</p>
    <form class="admin-form" method="post" action="{{ route('teacher.password.update') }}">@csrf @method('PUT')
        <label>Mật khẩu hiện tại <input type="password" name="current_password" maxlength="100" autocomplete="current-password" required></label>
        <label>Mật khẩu mới <input type="password" name="password" minlength="8" maxlength="100" autocomplete="new-password" required><small class="muted">Ít nhất 8 ký tự</small></label>
        <label>Nhập lại mật khẩu mới <input type="password" name="password_confirmation" minlength="8" maxlength="100" autocomplete="new-password" required></label>
        <div><button class="btn" type="submit">Đổi mật khẩu</button></div>
    </form>
</div>
@endsection
