@extends('teacher.layout')
@section('title', $group->exists ? $group->name : 'Tạo lớp')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Khóa '.$course->code, 'heading' => $group->exists ? $group->name : 'Tạo lớp', 'backUrl' => route('teacher.groups.index', ['course' => $course->id] + (request()->boolean('modal') ? ['modal' => 1] : [])), 'backLabel' => 'Về danh sách lớp'])
<form class="admin-form" method="post" action="{{ $group->exists ? route('teacher.groups.update', ['course' => $course->id, 'group' => $group->id]) : route('teacher.groups.store', $course->id) }}">@include('admin.partials.modal-field') @if($group->exists)@method('PUT')@endif
    <div class="card"><div class="form-grid">
        <label>Tên lớp <input name="name" value="{{ old('name', $group->name) }}" maxlength="100" required placeholder="Ví dụ: Lớp 1, Lớp tối"></label>
        <label>Giáo viên phụ trách <select name="teacher_id" data-select-filter="Tìm giáo viên"><option value="">Chưa có</option>@foreach($teachers as $item)<option value="{{ $item->id }}" @selected((string) old('teacher_id', $group->teacher_id) === (string) $item->id)>{{ $item->name }}</option>@endforeach</select></label>
        <label class="full">Ghi chú <input name="note" value="{{ old('note', $group->note) }}" maxlength="255"></label>
    </div></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $group->exists ? 'Lưu lớp' : 'Tạo lớp' }}</button></div>
</form>
@endsection
