@extends('teacher.layout')
@section('title', 'Lớp của khóa '.$course->code)
@section('content')
@php($modal = request()->boolean('modal') ? ['modal' => 1] : [])
@include('admin.app.partials.head', ['eyebrow' => 'Lớp trong khóa', 'heading' => $course->code, 'back' => 'teacher.courses.index', 'tag' => ['t-n', $enrollments->count().' học viên đang học']])
<div class="card"><div class="card-head"><h2>Lớp</h2><a class="btn sm" href="{{ route('teacher.groups.create', ['course' => $course->id] + $modal) }}">+ Tạo lớp</a></div><ul class="app-money people">
    @forelse($groups as $group)<li><span><strong>{{ $group->name }}</strong><small class="muted">{{ $group->enrollments_count }} học viên · {{ $group->teacher?->name ?? 'chưa có giáo viên phụ trách' }}{{ $group->note ? ' · '.$group->note : '' }}</small></span>
        <a class="btn gh sm" href="{{ route('teacher.groups.edit', ['course' => $course->id, 'group' => $group->id] + $modal) }}" aria-label="Sửa {{ $group->name }}">Sửa</a>
        @if($group->enrollments_count === 0)<form method="post" action="{{ route('teacher.groups.destroy', ['course' => $course->id, 'group' => $group->id]) }}">@include('admin.partials.modal-field') @method('DELETE')<button class="btn gh sm" type="submit" aria-label="Xóa {{ $group->name }}">Xóa</button></form>@endif</li>
    @empty<li class="muted">Khóa chưa chia lớp. Chia lớp để dễ theo dõi, không bắt buộc.</li>@endforelse
</ul></div>
@if($groups->isNotEmpty())<div class="card"><h2>Xếp học viên vào lớp</h2>
    @if($enrollments->isEmpty())<p class="muted">Khóa chưa có học viên đang học.</p>
    @else<form class="admin-form" method="post" action="{{ route('teacher.groups.assign', $course->id) }}">@include('admin.partials.modal-field') @method('PUT')
        <div class="check-list">@foreach($enrollments as $enrollment)<label class="app-check"><input type="checkbox" name="enrollment_ids[]" value="{{ $enrollment->id }}" @checked(in_array((string) $enrollment->id, array_map('strval', (array) old('enrollment_ids', [])), true))><span>{{ $enrollment->student->name }}<small class="muted">{{ $enrollment->trainingGroup?->name ?? 'Chưa có lớp' }}</small></span></label>@endforeach</div>
        <label>Chuyển người đã chọn vào <select name="training_group_id">@foreach($groups as $group)<option value="{{ $group->id }}" @selected((string) old('training_group_id') === (string) $group->id)>{{ $group->name }}</option>@endforeach<option value="">Không thuộc lớp nào</option></select></label>
        <div><button class="btn" type="submit">Chuyển lớp</button></div>
    </form>@endif
</div>@endif
@endsection
