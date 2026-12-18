@extends('teacher.layout')
@section('title', $course->exists ? 'Khóa '.$course->code : 'Tạo khóa')
@section('content')
@php
    $date = fn (string $field) => old($field, $course->{$field}?->format('Y-m-d'));
    $value = fn (string $field) => old($field, $course->{$field});
    $program = old('program', $course->program?->value);
    $locked = $course->exists && $course->enrollments_count > 0 && $course->program !== null;
    $teachers = (int) $school->theory_teacher_count + (int) $school->practice_teacher_count;
@endphp
@include('admin.app.partials.head', ['eyebrow' => 'Khóa đào tạo', 'heading' => $course->exists ? $course->code : 'Tạo khóa', 'back' => 'teacher.courses.index'] + ($course->exists ? ['tag' => [$course->is_open ? 't-ok' : 't-n', $course->enrollments_count.' học viên · '.($course->is_open ? 'đang nhận' : 'đã đóng')]] : []))
<form class="admin-form school-form" method="post" action="{{ $course->exists ? route('teacher.courses.update', $course->id) : route('teacher.courses.store') }}">
    @include('admin.partials.modal-field') @if($course->exists)@method('PUT')@endif
    <div class="card"><fieldset><legend>Thông tin khóa</legend><div class="form-grid">
        @if($course->exists)
        <label>Mã khóa <input name="code" value="{{ $value('code') }}" maxlength="30" required><small class="muted">5 số mã cơ sở, chữ K, 2 số cuối của năm khai giảng, 4 số thứ tự</small></label>
        @else
        <label>Mã khóa <input value="Tự tạo khi lưu" disabled><small class="muted">{{ $registryCode ? "Bắt đầu bằng mã cơ sở {$registryCode}, theo năm khai giảng và số thứ tự." : "Trường chưa có mã cơ sở nên tạm dùng {$coursePrefix}. Khi AMI bổ sung mã cơ sở, hãy sửa lại mã khóa." }}</small></label>
        @endif
        <label>Tên khóa <input name="name" value="{{ $value('name') }}" maxlength="150" required></label>
        <label>Hạng đào tạo <select name="program" required><option value="">Chọn hạng</option>@foreach($programs as $item)<option value="{{ $item['value'] }}" @selected($program === $item['value'])>{{ $item['label'] }} (tối đa {{ $item['max_days'] }} ngày)</option>@endforeach</select>@if($locked)<small class="muted">Khóa đã có học viên nên không đổi được hạng</small>@endif</label>
        <label>Trạng thái <select name="status" required>@foreach(\App\Enums\TrainingCourseStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('status', $course->status?->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select></label>
        <label>Ngày khai giảng <input type="date" name="starts_on" value="{{ $date('starts_on') }}" required></label>
        <label>Ngày bế giảng <input type="date" name="ends_on" value="{{ $date('ends_on') }}" required></label>
        <label>Học viên học tập trung <input type="number" name="class_theory_students" value="{{ old('class_theory_students', $course->class_theory_students ?? 0) }}" min="0" max="9999" required></label>
        <label>Học viên tự học, từ xa <input type="number" name="remote_theory_students" value="{{ old('remote_theory_students', $course->remote_theory_students ?? 0) }}" min="0" max="9999" required></label>
        <div class="full"><input type="hidden" name="is_open" value="0"><label class="app-check"><input type="checkbox" name="is_open" value="1" @checked(old('is_open', $course->is_open))> Đang nhận học viên</label><small class="muted">Khóa nháp, đã kết thúc hoặc đã hủy tự ngừng nhận học viên.</small></div>
    </div></fieldset></div>

    <div class="card"><fieldset><legend>Báo cáo đăng ký và quyết định khai giảng</legend><div class="form-grid">
        <label>Số báo cáo <input name="report_no" value="{{ $value('report_no') }}" maxlength="50"></label>
        <label>Ngày báo cáo <input type="date" name="reported_on" value="{{ $date('reported_on') }}">@if($reportDue)<small class="muted">Hạn gửi Sở Xây dựng: {{ $reportDue->format('d/m/Y') }}</small>@endif</label>
        <label>Số quyết định <input name="decision_no" value="{{ $value('decision_no') }}" maxlength="50"></label>
        <label>Ngày quyết định <input type="date" name="decided_on" value="{{ $date('decided_on') }}"></label>
    </div></fieldset></div>

    <div class="card"><fieldset><legend>Kế hoạch đào tạo</legend><div class="form-grid">
        <label>Ngày kiểm tra lý thuyết <input type="date" name="theory_test_on" value="{{ $date('theory_test_on') }}"></label>
        <label>Ngày kiểm tra thực hành <input type="date" name="practice_test_on" value="{{ $date('practice_test_on') }}"></label>
        @foreach(\App\Models\TrainingCourse::PLAN_COUNTS as $field => $label)<label>{{ \Illuminate\Support\Str::ucfirst($label) }} <input type="number" name="{{ $field }}" value="{{ $value($field) }}" min="0" max="9999"></label>@endforeach
        <p class="muted full">Trường đang khai {{ $teachers }} giáo viên, {{ (int) $school->practice_vehicle_count }} xe tập lái. Sửa ở Thông tin trường.</p>
    </div></fieldset></div>

    <div class="card"><fieldset><legend>Lịch hiện cho học viên</legend><div class="form-grid">
        @foreach(['public_starts_on' => 'Khai giảng', 'roster_closes_on' => 'Chốt khóa', 'basic_yard_on' => 'Học sân thô', 'dat_starts_on' => 'Chạy DAT', 'figure_yard_on' => 'Tập sa hình', 'exam_expected_on' => 'Sát hạch dự kiến'] as $field => $label)<label>{{ $label }} <input type="date" name="{{ $field }}" value="{{ $date($field) }}"></label>@endforeach
        <p class="muted full">Khai giảng để trống thì học viên thấy ngày khai giảng ở trên. Ngày chốt khóa chỉ để ghi nhớ, học viên không thấy.</p>
        <label class="full">Ghi chú <textarea name="note" maxlength="1000" rows="3">{{ $value('note') }}</textarea></label>
    </div></fieldset></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $course->exists ? 'Lưu khóa' : 'Tạo khóa' }}</button></div>
</form>
@endsection
