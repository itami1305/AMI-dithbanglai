@extends('teacher.layout')
@section('title', $student->name)
@section('content')
@php($number = \App\Services\App\TrainingRules::number(...))
@include('admin.app.partials.head', ['eyebrow' => 'Học viên hạng '.$enrollment->license_class_code.' · '.$student->phone, 'heading' => $student->name, 'back' => 'teacher.students.index', 'tag' => [\App\Enums\VolumeState::from($row['state'])->tone(), 'Tiến độ '.$row['percent'].'% · '.$row['state_label']]])
<div class="lead-layout">
    <div>
        @if($row['missing'] !== [])<div class="card"><h2>Bổ sung ghi danh</h2>
            <p class="muted">Học viên còn thiếu {{ implode(', ', $row['missing']) }} nên chưa có định mức giờ học. Lưu xong, cần đổi thì liên hệ AMI.</p>
            <form class="admin-form" method="post" action="{{ route('teacher.students.setup', $student->id) }}">@include('admin.partials.modal-field') @method('PUT')
                @if($enrollment->training_course_id === null)<label>Khóa <select name="training_course_id"><option value="">Chưa xếp khóa</option>@foreach($row['courses'] as $course)<option value="{{ $course['id'] }}" @selected((string) old('training_course_id') === (string) $course['id'])>{{ $course['code'] }}{{ $course['name'] ? ' · '.$course['name'] : '' }}</option>@endforeach</select>@if($row['courses']->isEmpty())<small class="muted">Trường chưa có khóa hạng {{ $enrollment->license_class_code }} nào đang nhận học viên.</small>@endif</label>@endif
                @if($enrollment->program === null)<label>Chương trình đào tạo <select name="program"><option value="">Lấy theo khóa</option>@foreach($row['programs'] as $program)<option value="{{ $program['value'] }}" @selected(old('program', $row['program']) === $program['value'])>{{ $program['label'] }}</option>@endforeach</select><small class="muted">Khóa đã chọn hạng đào tạo thì lấy theo khóa.</small></label>@endif
                <div><button class="btn" type="submit">Lưu ghi danh</button></div>
            </form>
        </div>@endif
        <div class="card"><h2>Khối lượng đào tạo</h2>
            @forelse($row['parts'] as $part)<div class="part-row"><div><strong>{{ $part['label'] }}</strong><span>{{ $number($part['value']) }}{{ $part['required'] !== null ? '/'.$number($part['required']) : '' }} {{ $part['unit'] }}</span></div>@if($part['percent'] !== null)<div class="meter" aria-hidden="true"><i style="width:{{ $part['percent'] }}%"></i></div>@endif<small class="muted">{{ $part['state_label'] }}{{ $part['official'] ? ' · số chính thức' : ' · số giáo viên ghi' }}</small></div>
            @empty<p class="muted">Chưa chốt định mức.</p>@endforelse
        </div>
        <div class="card"><h2>Buổi học gần đây</h2>
            <ul class="app-money">@forelse($bookings as $booking)<li><span><strong>{{ $booking->session->timeLabel() }}</strong><small class="muted">{{ $booking->session->type->label() }} · {{ $booking->session->teacher->name }}</small></span><span class="tag {{ $booking->status->tone() }}">{{ $booking->status->label() }}</span></li>
            @empty<li class="muted">Chưa có buổi học nào</li>@endforelse</ul>
        </div>
    </div>
    <div>
        <div class="card"><h2>Ghi danh</h2><dl class="detail-list">
            <div class="wide"><dt>Khóa</dt><dd>{{ $enrollment->course_code ?: 'Chưa xếp khóa' }}</dd></div>
            <div class="wide"><dt>Chương trình đào tạo</dt><dd>{{ $enrollment->program?->label() ?? 'Chưa chốt' }}</dd></div>
            <div class="wide"><dt>Ngày ghi danh</dt><dd>{{ $enrollment->created_at->format('d/m/Y') }}</dd></div>
        </dl></div>
        <div class="card"><h2>Các mốc khóa học</h2>
            @if($milestones === [])<p class="muted">Chưa có mốc nào.</p>@else<ul class="timeline">@foreach($milestones as $step)<li @class(['is-note' => $step['state'] !== 'todo'])><div class="timeline-head"><strong>{{ $step['label'] }}</strong><span class="muted">{{ ['done' => 'Xong', 'current' => 'Đang học', 'todo' => 'Chưa đến'][$step['state']] }}</span></div><div class="muted">{{ $step['detail'] }}</div></li>@endforeach</ul>@endif
        </div>
    </div>
</div>
@endsection
