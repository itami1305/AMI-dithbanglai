@extends('teacher.layout')
@section('title', $exam->name)
@section('content')
@php($pending = $exam->status === \App\Enums\ExamEventStatus::Pending)
@include('admin.app.partials.head', ['eyebrow' => 'Kỳ sát hạch hạng '.$exam->license_class_code, 'heading' => $exam->name, 'back' => 'teacher.exams.index', 'tag' => [$exam->status->tone(), $exam->status->label()]])
<div class="card"><dl class="detail-list">
    <div><dt>Thời gian</dt><dd>{{ $exam->starts_at->format('H:i, d/m/Y') }}</dd></div>
    <div><dt>Địa điểm</dt><dd>{{ $exam->location }}</dd></div>
    <div><dt>Người đề xuất</dt><dd>{{ $exam->creator?->name ?? 'AMI' }}</dd></div>
    @if($exam->status_note)<div><dt>Ghi chú của AMI</dt><dd>{{ $exam->status_note }}</dd></div>@endif
</dl></div>
<div class="card"><h2>Đã xếp {{ $exam->registrations->count() }} học viên</h2><ul class="app-money people">
    @forelse($exam->registrations as $registration)
    @php($outcome = \App\Http\Controllers\Teacher\ExamController::OUTCOMES[$registration->outcome()])
    <li><span><strong>{{ $registration->student->name }}</strong><small class="muted">{{ $registration->student->enrollment?->course_code ?? 'Chưa có khóa' }}</small></span>@unless($pending)<span class="tag {{ $outcome[0] }}">{{ $outcome[1] }}</span>@endunless</li>
    @empty<li class="muted">Chưa xếp học viên nào</li>@endforelse
</ul></div>
@if($pending)<div class="card"><h2>Học viên hạng {{ $exam->license_class_code }} của trường</h2><ul class="app-money people">
    @forelse($candidates as $row)
    <li><span><strong>{{ $row['name'] }}</strong><small class="muted">{{ $row['course_code'] ?? 'Chưa có khóa' }} · tiến độ {{ $row['percent'] }}%</small>@if($row['issues']->isNotEmpty())<small class="issue">Chưa xếp được: {{ $row['issues']->implode('; ') }}</small>@elseif($row['warnings']->isNotEmpty())<small class="muted">Lưu ý: {{ $row['warnings']->implode('; ') }}</small>@endif</span>
        @if($row['issues']->isEmpty())<form method="post" action="{{ route('teacher.exams.students', $exam->id) }}">@include('admin.partials.modal-field')<input type="hidden" name="student_id" value="{{ $row['id'] }}"><button class="btn sm" type="submit" aria-label="Xếp {{ $row['name'] }}">Xếp thi</button></form>@endif</li>
    @empty<li class="muted">Không còn học viên nào để xếp</li>@endforelse
</ul></div>
@else<p class="muted">Muốn thêm hoặc bớt học viên sau khi duyệt, hãy liên hệ AMI.</p>@endif
@endsection
