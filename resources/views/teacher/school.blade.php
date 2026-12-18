@extends('teacher.layout')
@section('title', 'Thông tin trường')
@section('content')
@php($number = fn ($value, string $unit = '') => $value === null ? 'Chưa khai' : number_format($value, 0, ',', '.').$unit)
<div class="top"><div><div class="eyebrow">{{ $school->type->label() }}</div><h1>{{ $school->name }}</h1></div>@if($teacher->isManager())<div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.school.edit') }}">Sửa thông tin</a></div>@endif</div>
@foreach($school->expiryWarnings() as $warning)<div class="warn-box" role="note">{{ $warning }}. Gửi giấy phép mới cho AMI để cập nhật.</div>@endforeach
<div class="user-grid">
    <div class="card"><h2>Liên hệ</h2><dl class="detail-list">
        <div><dt>Số điện thoại</dt><dd>{{ $school->phone ?: 'Chưa khai' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $school->email ?: 'Chưa khai' }}</dd></div>
        <div><dt>Website</dt><dd>{{ $school->website ?: 'Chưa khai' }}</dd></div>
        <div><dt>Người đại diện</dt><dd>{{ $school->representative ?: 'Chưa khai' }}</dd></div>
        <div class="wide"><dt>Địa chỉ</dt><dd>{{ $school->fullAddress() ?: 'Chưa khai' }}</dd></div>
    </dl></div>
    <div class="card"><h2>Cơ sở vật chất</h2><dl class="detail-list">
        <div><dt>Diện tích sân tập</dt><dd>{{ $number($school->yard_area, ' m²') }}</dd></div>
        <div><dt>Xe tập lái</dt><dd>{{ $number($school->practice_vehicle_count) }}</dd></div>
        <div><dt>Cabin học lái</dt><dd>{{ $number($school->simulator_count) }}</dd></div>
        <div><dt>Thiết bị DAT</dt><dd>{{ $school->has_dat ? 'Có' : 'Chưa có' }}</dd></div>
        <div><dt>Giáo viên lý thuyết</dt><dd>{{ $number($school->theory_teacher_count) }}</dd></div>
        <div><dt>Giáo viên thực hành</dt><dd>{{ $number($school->practice_teacher_count) }}</dd></div>
    </dl></div>
</div>
<div class="card"><h2>Giấy phép đào tạo</h2><p class="muted form-note">Tên trường, loại cơ sở và giấy phép do AMI đối chiếu và sửa.</p><dl class="detail-list">
    <div><dt>Số giấy phép</dt><dd>{{ $school->training_license_no ?: 'Chưa khai' }}</dd></div>
    <div><dt>Cơ quan cấp</dt><dd>{{ $school->training_license_issuer ?: 'Chưa khai' }}</dd></div>
    <div><dt>Ngày cấp</dt><dd>{{ $school->training_license_issued_at?->format('d/m/Y') ?? 'Chưa khai' }}</dd></div>
    <div><dt>Ngày hết hạn</dt><dd>{{ $school->training_license_expires_at?->format('d/m/Y') ?? 'Không ghi thời hạn' }}</dd></div>
    <div><dt>Mã cơ sở đào tạo</dt><dd>{{ $school->registry_code ?: 'Chưa khai' }}</dd></div>
    <div><dt>Hạng đào tạo</dt><dd>{{ implode(', ', $classes) }}</dd></div>
</dl></div>
@endsection
