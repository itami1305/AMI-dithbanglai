@extends('teacher.layout')
@section('title', 'Tổng quan')
@section('content')
<div class="top"><div><div class="eyebrow">{{ $school->name }}</div><h1>Tổng quan</h1></div></div>
<div class="stats">
    <a class="card stat" href="{{ route('teacher.students.index') }}"><span>Học viên đang học</span><b>{{ $studying }}</b><span>Đã ghi danh vào trường</span></a>
    <a class="card stat" href="{{ route('teacher.courses.index') }}"><span>Khóa đang nhận học viên</span><b>{{ $openCourses }}</b><span>Khóa đào tạo</span></a>
    <a class="card stat" href="{{ route('teacher.teachers.index', ['status' => 'approved']) }}"><span>Giáo viên dạy</span><b>{{ $approvedTeachers }}</b><span>Đã duyệt</span></a>
    <a class="card stat" href="{{ route('teacher.teachers.index', ['status' => 'pending']) }}"><span>Giáo viên chờ duyệt</span><b>{{ $pendingTeachers }}</b><span>Cần xem xét</span></a>
</div>
<div class="card"><h2>Việc cần làm</h2>
    @forelse($tasks as $task)
    <div class="task-row"><div><strong>{{ $task['title'] }}</strong>@if($task['urgent']) <span class="tag t-r">Cần làm sớm</span>@endif<div class="muted">{{ $task['detail'] }}</div></div>
        <a class="btn gh sm" href="{{ $task['url'] }}" @if($task['modal']) data-modal-url @endif>{{ $task['action'] }}</a></div>
    @empty<p class="empty">Không có việc nào đang chờ</p>@endforelse
    <p class="muted">Ca dạy, xác nhận lượt đặt và ghi kết quả buổi học vẫn làm trên app.</p>
</div>
<div class="card"><div class="card-head"><h2>Khóa đang nhận học viên</h2><a class="btn gh sm" href="{{ route('teacher.courses.index') }}">Xem tất cả</a></div>
    <div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Khóa</th><th>Thời gian</th><th>Học viên</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
    @forelse($courses as $course)@include('teacher.partials.course-row')
    @empty<tr><td colspan="4" class="empty">Chưa có khóa nào đang nhận học viên</td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection
