@extends('teacher.layout')
@section('title', 'Đánh giá')
@section('content')
<div class="top"><div><div class="eyebrow">Học viên đánh giá, không hiện tên</div><h1>Đánh giá</h1></div></div>
<div class="lead-layout">
    <div class="card"><h2>Gần đây</h2><ul class="app-money people">
        @forelse($reviews['recent'] as $review)
        <li><span><strong>{{ $review['stars'] }}/5 sao</strong><small class="muted">Buổi học {{ \Illuminate\Support\Carbon::parse($review['session_date'])->format('d/m/Y') }}</small>@if($review['comment'])<div>{{ $review['comment'] }}</div>@endif</span>
            @if($review['rewarded'])<span class="tag t-ok">Có thưởng</span>@endif
            @if($review['reported'])<span class="tag t-n">Đã báo AMI</span>@else<a class="btn gh sm" data-modal-url href="{{ route('teacher.reviews.report', $review['id']) }}">Báo không đúng</a>@endif</li>
        @empty<li class="muted">Chưa có đánh giá nào</li>@endforelse
    </ul></div>
    <div>
        <div class="card"><h2>{{ $reviews['average'] ?? '-' }}/5 sao</h2><p class="muted">{{ $reviews['count'] }} lượt đánh giá</p>
            @foreach($reviews['distribution'] as $row)<div class="part-row"><div><span>{{ $row['stars'] }} sao</span><span class="muted">{{ $row['count'] }}</span></div><div class="meter" aria-hidden="true"><i style="width:{{ $reviews['count'] ? round($row['count'] / $reviews['count'] * 100) : 0 }}%"></i></div></div>@endforeach
        </div>
        <div class="card"><h2>Từng tiêu chí</h2><ul class="app-money">@foreach($reviews['criteria'] as $row)<li><span>{{ $row['label'] }}</span><strong>{{ $row['average'] ?? 'Chưa có' }}</strong></li>@endforeach</ul></div>
        <div class="card"><h2>Thưởng</h2><p class="muted">{{ number_format($reviews['reward']['amount'], 0, ',', '.') }}đ mỗi đánh giá từ {{ $reviews['reward']['min_stars'] }} sao.</p><ul class="app-money">@foreach($reviews['reward']['months'] as $month)<li><span>{{ $month['label'] }}<small class="muted">{{ $month['good'] }} đánh giá tốt</small></span><strong>{{ number_format($month['total'], 0, ',', '.') }}đ</strong></li>@endforeach</ul></div>
    </div>
</div>
@endsection
