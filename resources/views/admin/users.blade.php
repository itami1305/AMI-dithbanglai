@extends('admin.layout')
@section('title', 'Tài khoản quản trị')
@section('content')
<h1>Tài khoản quản trị</h1>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@foreach($users as $user)
<form class="admin-form" method="post" action="{{ route('admin.users.update', $user) }}">@csrf @method('PUT')<fieldset><legend>{{ $user->email }}</legend>
<label>Tên <input name="name" value="{{ $user->name }}" required></label><label>Email <input type="email" name="email" value="{{ $user->email }}" required></label>
<label>Mật khẩu mới (để trống nếu không đổi) <input type="password" name="password" minlength="12"></label><label>Xác nhận mật khẩu <input type="password" name="password_confirmation"></label>
<label>Hoạt động <select name="is_active"><option value="1" @selected($user->is_active)>Có</option><option value="0" @selected(!$user->is_active)>Không</option></select></label><button class="btn">Lưu</button></fieldset></form>
@endforeach
<h2>Thêm tài khoản</h2><form class="admin-form" method="post" action="{{ route('admin.users.store') }}">@csrf<label>Tên <input name="name" required></label><label>Email <input type="email" name="email" required></label><label>Mật khẩu (tối thiểu 12 ký tự) <input type="password" name="password" minlength="12" required></label><label>Xác nhận mật khẩu <input type="password" name="password_confirmation" required></label><button class="btn">Tạo tài khoản</button></form>
@endsection
