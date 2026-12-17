@extends('admin.layout')
@section('title', $exam->exists ? $exam->name : 'Tạo kỳ thi')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Kỳ thi học viên'.($exam->creator ? ' · giáo viên '.$exam->creator->name.' tạo' : ''), 'heading' => $exam->exists ? $exam->name : 'Tạo kỳ thi', 'back' => 'admin.app-exams.index'] + ($exam->exists ? ['tag' => [$exam->status->tone(), $exam->status->label()]] : []))
<div class="card"><form class="admin-form" method="post" action="{{ $exam->exists ? route('admin.app-exams.update', $exam) : route('admin.app-exams.store') }}">
    @include('admin.partials.modal-field') @if($exam->exists)@method('PUT')@endif
    <div class="form-grid">
        <label class="full">Tên kỳ thi <input name="name" value="{{ old('name', $exam->name) }}" maxlength="150" required></label>
        <label class="full">Trường <select name="exam_school_id" data-select-filter="Tìm trường" required><option value="">Chọn trường</option>@foreach($schools as $school)<option value="{{ $school->id }}" @selected((string) old('exam_school_id', $exam->exam_school_id) === (string) $school->id)>{{ $school->name }}</option>@endforeach</select></label>
        <label>Hạng <select name="license_class_code" required>@foreach($classes as $class)<option value="{{ $class->code }}" @selected(old('license_class_code', $exam->license_class_code ?? 'B') === $class->code)>{{ $class->name }}</option>@endforeach</select></label>
        <label>Thời gian <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}" required></label>
        <label class="full">Địa điểm <input name="location" value="{{ old('location', $exam->location) }}" maxlength="200" required></label>
        <label>Trạng thái <select name="status">@foreach(\App\Enums\ExamEventStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('status', $exam->status->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select></label>
        <label>Ghi chú trạng thái <input name="status_note" value="{{ old('status_note', $exam->status_note) }}" maxlength="255"></label>
    </div>
    <p class="muted">Học viên chỉ thấy kỳ thi khi trạng thái là Đã duyệt hoặc Đã thi.</p>
    <button class="btn" type="submit">{{ $exam->exists ? 'Lưu kỳ thi' : 'Tạo kỳ thi' }}</button>
</form></div>
@if($exam->exists)
<div class="card"><h2>Học viên dự thi ({{ $exam->registrations->count() }})</h2>
    @if($exam->registrations->isNotEmpty())
    <form class="admin-form" id="exam-results" method="post" action="{{ route('admin.app-exams.results', $exam) }}">@include('admin.partials.modal-field') @method('PUT')</form>
    <div class="app-results">@foreach($exam->registrations as $registration)
        <div class="app-result"><div><strong>{{ $registration->student->name }}</strong><div class="muted">{{ $registration->student->enrollment?->course_code }}</div>@if($registration->override_reason)<div class="muted">Xếp khi chưa đủ khối lượng: {{ $registration->override_reason }}</div>@endif</div>
            @foreach(\App\Models\ExamRegistration::PARTS as $part => $label)<label>{{ $label }} <select form="exam-results" name="results[{{ $registration->id }}][{{ $part }}]"><option value="">Chưa có</option>@foreach(\App\Models\ExamRegistration::RESULTS as $value => $name)<option value="{{ $value }}" @selected(($registration->results[$part] ?? null) === $value)>{{ $name }}</option>@endforeach</select></label>@endforeach
            <form method="post" action="{{ route('admin.app-exams.students.destroy', [$exam, $registration]) }}" onsubmit="return confirm('Bỏ học viên khỏi kỳ thi?')">@include('admin.partials.modal-field') @method('DELETE')<button class="btn danger icon-btn" type="submit" aria-label="Bỏ {{ $registration->student->name }}" title="Bỏ"><x-admin.icon name="trash" /></button></form>
        </div>
    @endforeach</div>
    <p><button class="btn" type="submit" form="exam-results">Lưu kết quả</button></p>
    @endif
    <form class="admin-form" method="post" action="{{ route('admin.app-exams.students.store', $exam) }}">@include('admin.partials.modal-field')
        <label>Xếp thêm học viên <select name="student_id" data-select-filter="Tìm học viên" required><option value="">{{ $candidates->isEmpty() ? 'Không còn học viên cùng trường, cùng hạng' : 'Chọn học viên' }}</option>@foreach($candidates as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $candidate->phone }}</option>@endforeach</select></label>
        <label>Lý do vẫn xếp khi chưa đủ khối lượng đào tạo <input name="override_reason" value="{{ old('override_reason') }}" maxlength="255" placeholder="Chỉ nhập khi cần bỏ qua"><small class="muted">Để trống thì học viên chưa đủ khối lượng {{ \App\Support\AppSettings::get('app_exam_block_volume') ? 'bị chặn' : 'vẫn xếp được, hệ thống chỉ cảnh báo' }}. Chưa lập học phí hoặc còn nợ học phí luôn bị chặn.</small></label>
        <div><button class="btn gh" type="submit">Xếp học viên</button></div>
    </form>
</div>
@endif
@endsection
