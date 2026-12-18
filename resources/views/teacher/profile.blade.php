@extends('teacher.layout')
@section('title', 'Hồ sơ của tôi')
@section('content')
<div class="top"><div><div class="eyebrow">{{ $teacher->position->label() }} · {{ $teacher->school->name }}</div><h1>{{ $teacher->name }}</h1></div></div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="stats">
    <a class="card stat" href="{{ route('teacher.sessions.index') }}"><span>Ca đã dạy tháng này</span><b>{{ $stats['month_sessions'] }}</b><span>{{ \App\Services\App\TrainingRules::number($stats['month_hours']) }} giờ</span></a>
    <div class="card stat"><span>Học viên đang dạy</span><b>{{ $stats['active_students'] }}</b><span>Đã từng học ca của bạn</span></div>
    <a class="card stat" href="{{ route('teacher.reviews.index') }}"><span>Điểm đánh giá</span><b>{{ $rating['average'] ?? '-' }}</b><span>{{ $rating['count'] }} lượt đánh giá</span></a>
</div>
<div class="lead-layout">
    <div class="card"><h2>Thông tin tự cập nhật</h2><form class="admin-form" method="post" action="{{ route('teacher.profile.update') }}">@csrf @method('PUT')<div class="form-grid">
        <label>Email <input type="email" name="email" value="{{ old('email', $teacher->email) }}" maxlength="150"></label>
        <label>Bãi tập <input name="training_ground" value="{{ old('training_ground', $teacher->training_ground) }}" maxlength="150"></label>
        <label>Biển số xe <input name="vehicle_plate" value="{{ old('vehicle_plate', $teacher->vehicle_plate) }}" maxlength="20"></label>
        <label>Loại xe <input name="vehicle_type" value="{{ old('vehicle_type', $teacher->vehicle_type) }}" maxlength="50"></label>
        <p class="muted full">Học viên thấy biển số và loại xe này khi ca không gắn xe của trường.</p>
        <div class="full"><button class="btn" type="submit">Lưu hồ sơ</button></div>
    </div></form></div>
    <div><div class="card"><h2>Do trường và AMI quản lý</h2><dl class="detail-list one">
        <div><dt>Số điện thoại đăng nhập</dt><dd>{{ $teacher->phone }}</dd></div>
        <div><dt>Hạng được dạy</dt><dd>{{ implode(', ', $teacher->license_classes ?? []) ?: 'Chưa khai' }}</dd></div>
        <div><dt>Giấy phép dạy lái</dt><dd>{{ $teacher->teaching_permit_no ?: 'Chưa khai' }}@include('teacher.partials.permit-tag')</dd></div>
    </dl><p class="muted">Cần sửa thì báo giáo viên điều hành hoặc AMI.</p></div></div>
</div>
@endsection
