@extends('teacher.layout')
@section('title', 'Khai ca')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Lịch dạy', 'heading' => 'Khai ca', 'back' => 'teacher.sessions.index'])
<form class="admin-form school-form" method="post" action="{{ route('teacher.sessions.store') }}">@include('admin.partials.modal-field')
    <div class="card"><fieldset><legend>Thông tin ca</legend><div class="form-grid">
        <label>Ngày <input type="date" name="date" value="{{ old('date', today()->addDay()->toDateString()) }}" min="{{ today()->toDateString() }}" required></label>
        @include('teacher.partials.session-fields', ['slot' => ['type' => $type->value, 'content' => '', 'location' => $type === \App\Enums\TrainingType::Theory ? '' : $ground, 'start' => '08:00', 'end' => '10:00', 'capacity' => $type === \App\Enums\TrainingType::Theory ? 30 : 1, 'cancel_hours' => 12, 'training_vehicle_id' => null]])
    </div></fieldset></div>
    <div class="card"><fieldset><legend>Xếp sẵn học viên</legend>
        <label>Học viên <select name="student_ids[]" multiple data-multiselect-filter="Tìm học viên">@foreach($students as $student)<option value="{{ $student['id'] }}" @selected(in_array((string) $student['id'], array_map('strval', (array) old('student_ids', [])), true))>{{ $student['name'] }} · hạng {{ $student['license_class'] }}{{ $student['course_code'] ? ' · '.$student['course_code'] : '' }}{{ $student['needs_theory'] ? ' · chưa có lịch lý thuyết' : '' }}</option>@endforeach</select><small class="muted">Không bắt buộc. Học viên được xếp sẵn khỏi phải đặt, app báo lịch ngay. Một người vướng thì cả ca chưa lưu.</small></label>
    </fieldset></div>
    <div class="form-foot"><button class="btn" type="submit">Khai ca</button></div>
</form>
@endsection
