@extends('admin.layout')
@section('title', 'Xử lý đánh giá')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Đánh giá buổi học', 'heading' => $review->stars.' sao cho '.$review->teacher->name, 'back' => 'admin.app-reviews.index'])
<div class="card"><dl class="detail-list">
    <div><dt>Học viên</dt><dd>{{ $review->booking->student->name }}</dd></div>
    <div><dt>Buổi học</dt><dd>{{ $review->booking->session->timeLabel() }}</dd></div>
    <div class="wide"><dt>Tiêu chí</dt><dd>{{ collect(\App\Models\SessionReview::CRITERIA)->map(fn ($label, $key) => $label.' '.($review->criteria[$key] ?? '—'))->implode(' · ') }}</dd></div>
    <div class="wide"><dt>Nhận xét</dt><dd>{{ $review->comment ?: '—' }}</dd></div>
    @if($review->report_reason)<div class="wide"><dt>Giáo viên báo</dt><dd>{{ $review->report_reason }}</dd></div>@endif
</dl></div>
<div class="card"><form class="admin-form" method="post" action="{{ route('admin.app-reviews.update', $review) }}">@include('admin.partials.modal-field') @method('PUT')
    <div class="form-grid">
        <label>Nhận xét <select name="is_hidden"><option value="0">Giáo viên đọc được</option><option value="1" @selected((string) old('is_hidden', (int) $review->is_hidden) === '1')>Ẩn với giáo viên</option></select></label>
        <label>Điểm sao <select name="is_excluded"><option value="0">Tính vào điểm và thưởng</option><option value="1" @selected((string) old('is_excluded', (int) $review->is_excluded) === '1')>Không tính</option></select></label>
        <label class="full">Lý do xử lý <input name="moderation_note" value="{{ old('moderation_note', $review->moderation_note) }}" maxlength="255"></label>
    </div>
    <button class="btn" type="submit">Lưu</button>
</form></div>
@endsection
