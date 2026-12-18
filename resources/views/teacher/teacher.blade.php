@extends('teacher.layout')
@section('title', $teacher->name)
@section('content')
@include('admin.app.partials.head', ['eyebrow' => $teacher->position->label(), 'heading' => $teacher->name, 'back' => 'teacher.teachers.index', 'tag' => [$teacher->status->tone(), $teacher->status->label()]])
<div class="lead-layout">
    <div>
        <div class="card"><h2>Hồ sơ</h2><dl class="detail-list">
            <div><dt>Số điện thoại</dt><dd>{{ $teacher->phone }}</dd></div>
            <div><dt>Email</dt><dd>{{ $teacher->email ?: 'Chưa khai' }}</dd></div>
            <div><dt>Hạng được dạy</dt><dd>{{ implode(', ', $teacher->license_classes ?? []) ?: 'Chưa khai' }}</dd></div>
            <div><dt>Bãi tập</dt><dd>{{ $teacher->training_ground ?: 'Chưa khai' }}</dd></div>
            <div><dt>Biển số xe</dt><dd>{{ $teacher->vehicle_plate ?: 'Chưa khai' }}</dd></div>
            <div><dt>Loại xe</dt><dd>{{ $teacher->vehicle_type ?: 'Chưa khai' }}</dd></div>
            <div><dt>Ngày đăng ký</dt><dd>{{ $teacher->created_at->format('d/m/Y') }}</dd></div>
            <div><dt>Số ca đã dạy</dt><dd>{{ $taught }}</dd></div>
        </dl></div>
        <div class="card"><h2>Ca dạy sắp tới</h2>
            <ul class="app-money">@forelse($upcoming as $session)<li><span><strong>{{ $session->timeLabel() }}</strong><small class="muted">{{ $session->type->label() }}{{ $session->location ? ' · '.$session->location : '' }}</small></span><span class="tag t-n">{{ $session->holding_bookings_count }}/{{ $session->capacity }} chỗ</span></li>
            @empty<li class="muted">Chưa có ca dạy nào sắp tới</li>@endforelse</ul>
        </div>
    </div>
    <div>
    <div class="card"><h2>Giấy phép dạy lái</h2><p>{{ $teacher->teaching_permit_no ? 'Số '.$teacher->teaching_permit_no : 'Chưa khai số giấy phép' }}</p>@include('teacher.partials.permit-tag')
        <details class="app-add" @if($errors->hasAny(['teaching_permit_no', 'teaching_permit_expires_on'])) open @endif><summary>Cập nhật</summary><form class="admin-form" method="post" action="{{ route('teacher.teachers.permit', $teacher->id) }}">@include('admin.partials.modal-field') @method('PUT')
            <label>Số giấy phép <input name="teaching_permit_no" value="{{ old('teaching_permit_no', $teacher->teaching_permit_no) }}" maxlength="50"></label>
            <label>Ngày hết hạn <input type="date" name="teaching_permit_expires_on" value="{{ old('teaching_permit_expires_on', $teacher->teaching_permit_expires_on?->format('Y-m-d')) }}"><small class="muted">Hết hạn thì giáo viên không khai được ca mới</small></label>
            <div><button class="btn" type="submit">Lưu giấy phép</button></div></form></details>
    </div>
    <div class="card"><h2>Xét duyệt</h2>
        @if($teacher->approved_at)<p class="muted">Duyệt ngày {{ $teacher->approved_at->format('d/m/Y') }}.</p>@endif
        @if($teacher->status_note)<p class="muted">Lý do từ chối: {{ $teacher->status_note }}</p>@endif
        @if($canReview)
            @if($teacher->status !== \App\Enums\TeacherStatus::Approved)<form class="app-toggle" method="post" action="{{ route('teacher.teachers.review', $teacher->id) }}">@include('admin.partials.modal-field') @method('PUT')<input type="hidden" name="status" value="approved"><button class="btn" type="submit">Duyệt giáo viên</button></form>@endif
            @if($teacher->status !== \App\Enums\TeacherStatus::Rejected)<details class="app-add" @if($errors->has('reason')) open @endif><summary>{{ $teacher->status === \App\Enums\TeacherStatus::Approved ? 'Ngừng hợp tác' : 'Từ chối' }}</summary><form class="admin-form" method="post" action="{{ route('teacher.teachers.review', $teacher->id) }}">@include('admin.partials.modal-field') @method('PUT')<input type="hidden" name="status" value="rejected"><label>Lý do, giáo viên sẽ nhận được <input name="reason" value="{{ old('reason') }}" maxlength="255" required></label><button class="btn danger" type="submit">Xác nhận</button></form></details>@endif
        @elseif($teacher->isManager())<p class="muted">Tài khoản điều hành do AMI quản lý.</p>
        @else<p class="muted">AMI đã từ chối giáo viên này. Liên hệ AMI nếu cần duyệt lại.</p>@endif
    </div>
    </div>
</div>
@endsection
