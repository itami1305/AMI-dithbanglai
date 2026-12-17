@extends('admin.layout')
@section('title', 'Đánh giá giáo viên')
@section('content')
<div class="top"><div><div class="eyebrow">App giáo viên</div><h1>Đánh giá giáo viên</h1></div></div>
<form class="bar" method="get">
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại" aria-label="Tìm giáo viên">
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Giáo viên</th>
    <th>Trường</th>
    <th>Tổng đánh giá</th>
    <th>Điểm TB</th>
    <th>Báo cáo</th>
    <th><span class="sr-only">Thao tác</span></th>
</tr></thead><tbody>
@forelse($teachers as $teacher)
<tr>
    <td><strong>{{ $teacher->name }}</strong><div class="muted">{{ $teacher->phone }}</div></td>
    <td>{{ $teacher->school?->name ?? '—' }}</td>
    <td>{{ number_format($teacher->review_count) }} lượt</td>
    <td>@if($teacher->avg_stars)<span class="tag t-ok">{{ number_format($teacher->avg_stars, 1, ',') }} sao</span>@else<span class="muted">—</span>@endif</td>
    <td>@if($teacher->reported_count > 0)<span class="tag t-r">{{ $teacher->reported_count }} báo cáo</span>@else<span class="muted">—</span>@endif</td>
    <td><a class="btn gh sm" href="{{ route('admin.teacher-reviews.show', $teacher) }}" aria-label="Xem đánh giá {{ $teacher->name }}">Xem</a></td>
</tr>
@empty<tr><td colspan="6" class="empty">Chưa có dữ liệu đánh giá</td></tr>@endforelse
</tbody></table></div>{{ $teachers->links() }}</div>
@endsection
