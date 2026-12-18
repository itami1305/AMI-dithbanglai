@extends('teacher.layout')
@section('title', 'Báo đánh giá không đúng')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Buổi học '.$review->booking->session->starts_at->format('d/m/Y'), 'heading' => 'Đánh giá '.$review->stars.'/5 sao', 'back' => 'teacher.reviews.index'] + ($review->reported_at ? ['tag' => ['t-n', 'Đã báo AMI']] : []))
<div class="card">@if($review->comment && ! $review->is_hidden)<p>{{ $review->comment }}</p>@endif
    @if($review->reported_at)<p class="muted">Bạn đã báo ngày {{ \Illuminate\Support\Carbon::parse($review->reported_at)->format('d/m/Y') }}: {{ $review->report_reason }}</p>
    @else<form class="admin-form" method="post" action="{{ route('teacher.reviews.report.store', $review->id) }}">@include('admin.partials.modal-field')
        <label>Vì sao đánh giá này không đúng? <textarea name="reason" maxlength="500" rows="4" required>{{ old('reason') }}</textarea></label><div><button class="btn" type="submit">Gửi AMI xem xét</button></div></form>@endif
</div>
@endsection
