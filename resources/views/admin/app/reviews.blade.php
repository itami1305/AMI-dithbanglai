@extends('admin.layout')
@section('title', 'Đánh giá buổi học')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Đánh giá buổi học</h1></div></div>
<nav class="chips" aria-label="Lọc đánh giá"><a href="{{ route('admin.app-reviews.index') }}" @class(['chip', 'on' => ! $reported])>Tất cả</a><a href="{{ route('admin.app-reviews.index', ['reported' => 1]) }}" @class(['chip', 'on' => $reported])>Giáo viên báo <b>{{ $reportedCount }}</b></a></nav>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Đánh giá</th><th>Buổi học</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($reviews as $review)
<tr>
    <td><strong>{{ $review->stars }} sao</strong><div>{{ $review->comment ?: 'Không có nhận xét' }}</div>@if($review->report_reason)<div class="muted">Giáo viên báo: {{ $review->report_reason }}</div>@endif</td>
    <td>{{ $review->teacher->name }}<div class="muted">{{ $review->booking->student->name }} · {{ $review->booking->session->starts_at->format('d/m/Y') }}</div></td>
    <td>@if($review->is_hidden)<span class="tag t-n">Ẩn nhận xét</span>@endif @if($review->is_excluded)<span class="tag t-r">Không tính điểm</span>@endif @if(! $review->is_hidden && ! $review->is_excluded)<span class="tag t-ok">Đang tính</span>@endif</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.app-reviews.edit', $review) }}" aria-label="Xử lý đánh giá của {{ $review->booking->student->name }}">Xử lý</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có đánh giá</td></tr>@endforelse
</tbody></table></div>{{ $reviews->links() }}</div>
@endsection
