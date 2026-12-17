@extends('admin.layout')
@section('title', 'Giáo viên')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Giáo viên</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('admin.teachers.create') }}">+ Thêm giáo viên dạy</a></div></div>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('admin.teachers.index', array_filter(['q' => $term])) }}" @class(['chip', 'on' => ! $status])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\TeacherStatus::cases() as $case)<a href="{{ route('admin.teachers.index', array_filter(['q' => $term, 'status' => $case->value])) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
</nav>
<form class="bar" method="get">@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif<input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại" aria-label="Tìm giáo viên"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Giáo viên</th><th>Trường, xe</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($teachers as $teacher)
<tr>
    <td><strong>{{ $teacher->name }}</strong><div>{{ $teacher->phone }}</div><div class="muted">Hạng {{ implode(', ', $teacher->license_classes) }}</div></td>
    <td>@if($teacher->isManager())<span class="tag t-n">Điều hành</span> @endif{{ $teacher->school->name }}<div class="muted">{{ collect([$teacher->vehicle_plate, $teacher->vehicle_type])->filter()->implode(' · ') ?: 'Chưa có xe' }}</div></td>
    <td><span class="tag {{ $teacher->status->tone() }}">{{ $teacher->status->label() }}</span><div class="muted">{{ $teacher->sessions_count }} ca · {{ $teacher->reviews_avg_stars ? number_format($teacher->reviews_avg_stars, 1, ',').' sao' : 'chưa có đánh giá' }}</div>@unless($teacher->account)<div class="muted">Chưa có tài khoản app</div>@endunless</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.teachers.edit', $teacher) }}" aria-label="Mở {{ $teacher->name }}">{{ $teacher->status === \App\Enums\TeacherStatus::Pending ? 'Duyệt' : 'Mở' }}</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có giáo viên phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $teachers->links() }}</div>
@endsection
