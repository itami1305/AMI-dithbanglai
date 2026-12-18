@extends('teacher.layout')
@section('title', 'Khóa đào tạo')
@section('content')
<div class="top"><div><div class="eyebrow">{{ $school->name }}</div><h1>Khóa đào tạo</h1></div>@if($school->type->trains())<div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.courses.create') }}">+ Tạo khóa</a></div>@endif</div>
@unless($school->type->trains())<div class="warn-box" role="note">Trường chỉ đăng ký sát hạch nên không mở khóa đào tạo được. Cần đổi thì liên hệ AMI.</div>@endunless
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('teacher.courses.index', array_filter(['q' => $term])) }}" @class(['chip', 'on' => ! $status])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\TrainingCourseStatus::cases() as $case)<a href="{{ route('teacher.courses.index', array_filter(['q' => $term, 'status' => $case->value])) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
</nav>
<form class="bar" method="get">@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif<input name="q" value="{{ $term }}" placeholder="Tìm theo mã hoặc tên khóa" aria-label="Tìm khóa"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Khóa</th><th>Thời gian</th><th>Học viên</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($courses as $course)@include('teacher.partials.course-row')
@empty<tr><td colspan="4" class="empty">Chưa có khóa phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $courses->links() }}</div>
@endsection
