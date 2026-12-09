@extends('admin.layout')
@section('title', $user ? 'Sửa tài khoản' : 'Thêm tài khoản')
@section('content')
<div class="top"><h1>{{ $user ? 'Sửa tài khoản' : 'Thêm tài khoản' }}</h1></div>
<p><a href="{{ route('admin.users.index') }}">← Quay lại danh sách</a></p>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><form class="admin-form" method="post" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf @if($user) @method('PUT') @endif
    <label>Tên <input name="name" value="{{ old('name', $user?->name) }}" required></label>
    <label>Email <input type="email" name="email" value="{{ old('email', $user?->email) }}" required></label>
    <label>{{ $user ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu (tối thiểu 12 ký tự)' }} <input type="password" name="password" minlength="12" @required(!$user)></label>
    <label>Xác nhận mật khẩu <input type="password" name="password_confirmation" @required(!$user)></label>
    @if($user)<label>Hoạt động <select name="is_active"><option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>Có</option><option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>Không</option></select></label>@endif
    <button class="btn" type="submit">{{ $user ? 'Lưu thay đổi' : 'Tạo tài khoản' }}</button>
</form></div>
@endsection
