@extends('admin.layout')
@section('title', 'Tạo hồ sơ học viên – '.$lead->name)
@section('content')
@php($modal = request()->boolean('modal'))
<div class="top"><div><div class="eyebrow">Lead #{{ $lead->id }}</div><h1>Tạo hồ sơ học viên</h1></div></div>
@unless($modal)<p><a href="{{ route('admin.leads.show', $lead) }}">← Quay lại lead</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form class="admin-form" method="post" action="{{ route('admin.leads.convert', $lead) }}">
    @include('admin.partials.modal-field')

    <div class="card">
        <h2>Thông tin cá nhân</h2>
        <p class="muted">Điền từ hồ sơ lead. Có thể cập nhật thêm sau khi tạo xong.</p>
        <div class="form-grid">
            <label class="full">Họ tên <input name="name" value="{{ old('name', $lead->name) }}" maxlength="100" required></label>
            <label>Số điện thoại <input value="{{ $lead->phone }}" disabled><input type="hidden" name="phone" value="{{ $lead->phone }}"></label>
            <label>Ngày sinh <input type="date" name="birth_date" value="{{ old('birth_date') }}"></label>
            <label>Số CCCD/CMND <input name="id_number" value="{{ old('id_number') }}" maxlength="12" inputmode="numeric" placeholder="12 chữ số"></label>
        </div>
    </div>

    <div class="card">
        <h2>Tài khoản app <small class="muted">(không bắt buộc)</small></h2>
        <p class="muted">Đặt mật khẩu ngay nếu học viên cần đăng nhập sớm. Để trống nếu chưa cần.</p>
        <label>Mật khẩu <input type="password" name="password" minlength="8" maxlength="100" autocomplete="new-password" placeholder="Để trống nếu chưa tạo tài khoản"></label>
    </div>

    <div class="card">
        <h2>Ghi danh <small class="muted">(không bắt buộc)</small></h2>
        <p class="muted">Có thể bỏ qua và ghi danh sau tại trang dữ liệu app học viên.</p>
        <div class="form-grid">
            <label class="full">Trường
                <select name="exam_school_id" data-select-filter="Tìm trường">
                    <option value="">Chọn trường (không bắt buộc)</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->id }}" @selected((string) old('exam_school_id', $lead->exam_school_id) === (string) $school->id)>{{ $school->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Hạng
                <select name="license_class_code">
                    <option value="">Chọn hạng</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->code }}" @selected(old('license_class_code', strtoupper(\Illuminate\Support\Str::after((string) $lead->course, 'hang-'))) === $class->code)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            @include('admin.app.partials.course-select')
        </div>
    </div>

    @include('admin.app.partials.tuition-fields', ['allowLater' => true])

    <div><button class="btn" type="submit">Tạo hồ sơ học viên</button></div>
</form>
@endsection
