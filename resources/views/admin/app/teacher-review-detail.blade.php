@extends('admin.layout')
@section('title', 'Đánh giá – '.$teacher->name)
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Đánh giá giáo viên', 'heading' => $teacher->name, 'back' => 'admin.teacher-reviews.index'])
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Đánh giá</th>
    <th>Buổi học</th>
    <th>Trạng thái</th>
    <th><span class="sr-only">Thao tác</span></th>
</tr></thead><tbody>
@forelse($reviews as $review)
<tr>
    <td><strong>{{ $review->stars }} sao</strong><div>{{ $review->comment ?: 'Không có nhận xét' }}</div>@if($review->report_reason)<div class="muted">Báo: {{ $review->report_reason }}</div>@endif</td>
    <td>{{ $review->booking->student->name }}<div class="muted">{{ $review->booking->session->starts_at->format('d/m/Y') }}</div></td>
    <td>@if($review->is_hidden)<span class="tag t-n">Ẩn nhận xét</span>@endif @if($review->is_excluded)<span class="tag t-r">Không tính điểm</span>@endif @if(! $review->is_hidden && ! $review->is_excluded)<span class="tag t-ok">Đang tính</span>@endif</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.app-reviews.edit', $review) }}" aria-label="Xử lý đánh giá">Xử lý</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có đánh giá nào</td></tr>@endforelse
</tbody></table></div>{{ $reviews->links() }}</div>
@endsection
