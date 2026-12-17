@extends('admin.layout')
@section('title', $teacher->exists ? $teacher->name : 'Thêm giáo viên')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => $teacher->exists ? $teacher->position->label() : 'Giáo viên dạy', 'heading' => $teacher->exists ? $teacher->name : 'Thêm giáo viên dạy', 'back' => 'admin.teachers.index'] + ($teacher->exists ? ['tag' => [$teacher->status->tone(), $teacher->status->label()]] : []))
@php($selected = old('license_classes', $teacher->license_classes ?? []))
<div @class(['lead-layout' => $teacher->exists])>
    <div class="card"><h2>Hồ sơ</h2><form class="admin-form" method="post" action="{{ $teacher->exists ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}">
        @include('admin.partials.modal-field') @if($teacher->exists)@method('PUT')@endif
        <div class="form-grid">
            <label>Họ tên <input name="name" value="{{ old('name', $teacher->name) }}" maxlength="100" required></label>
            <label>Số điện thoại <input name="phone" value="{{ old('phone', $teacher->phone) }}" maxlength="20" inputmode="tel" required></label>
            <label class="full">Trường <select name="exam_school_id" data-select-filter="Tìm trường" required><option value="">Chọn trường</option>@foreach($schools as $school)<option value="{{ $school->id }}" @selected((string) old('exam_school_id', $teacher->exam_school_id) === (string) $school->id)>{{ $school->name }}</option>@endforeach</select></label>
            <label class="full">Hạng được dạy <select name="license_classes[]" multiple data-multiselect-filter="Tìm hạng bằng">@foreach($classes as $class)<option value="{{ $class->code }}" @selected(in_array($class->code, $selected, true))>{{ $class->name }}</option>@endforeach</select></label>
            <label>Email <input type="email" name="email" value="{{ old('email', $teacher->email) }}" maxlength="150"></label>
            <label>Bãi tập <input name="training_ground" value="{{ old('training_ground', $teacher->training_ground) }}" maxlength="150"></label>
            <label>Biển số xe <input name="vehicle_plate" value="{{ old('vehicle_plate', $teacher->vehicle_plate) }}" maxlength="20"></label>
            <label>Loại xe <input name="vehicle_type" value="{{ old('vehicle_type', $teacher->vehicle_type) }}" maxlength="50"></label>
        </div>
        <button class="btn" type="submit">{{ $teacher->exists ? 'Lưu thay đổi' : 'Thêm giáo viên' }}</button>
    </form></div>
    @if($teacher->exists)<div>
        <div class="card"><h2>Xác minh</h2>
            <p class="muted">Chỉ giáo viên đã duyệt mới khai ca và nhận học viên được. @if($teacher->approved_at)Duyệt ngày {{ $teacher->approved_at->format('d/m/Y') }}.@endif @if($teacher->status_note)Lý do từ chối: {{ $teacher->status_note }}.@endif</p>
            @if($teacher->status !== \App\Enums\TeacherStatus::Approved)<form class="app-toggle" method="post" action="{{ route('admin.teachers.status', $teacher) }}">@include('admin.partials.modal-field') @method('PUT')<input type="hidden" name="status" value="approved"><button class="btn" type="submit">Duyệt giáo viên</button></form>@endif
            @if($teacher->status !== \App\Enums\TeacherStatus::Rejected)<details class="app-add"><summary>{{ $teacher->status === \App\Enums\TeacherStatus::Approved ? 'Ngừng hợp tác' : 'Từ chối' }}</summary><form class="admin-form" method="post" action="{{ route('admin.teachers.status', $teacher) }}">@include('admin.partials.modal-field') @method('PUT')<input type="hidden" name="status" value="rejected"><label>Lý do <input name="status_note" maxlength="255" required></label><button class="btn danger" type="submit">Xác nhận</button></form></details>@endif
        </div>
        @include('admin.app.partials.account', ['owner' => $teacher, 'saveUrl' => route('admin.teachers.account', $teacher), 'toggleUrl' => route('admin.teachers.account.active', $teacher)])
    </div>@endif
</div>
@endsection
