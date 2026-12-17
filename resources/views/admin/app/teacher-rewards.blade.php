@extends('admin.layout')
@section('title', 'Thưởng giáo viên')
@section('content')
<div class="top"><div><div class="eyebrow">App giáo viên</div><h1>Thưởng đánh giá giáo viên</h1></div>
    <div class="top-actions"><p class="muted">Từ {{ $minStars }} sao · {{ number_format($amount, 0, ',', '.') }}đ/lượt · <a href="{{ route('admin.settings.index') }}">Sửa cấu hình</a></p></div>
</div>
<form class="bar" method="get">
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại" aria-label="Tìm giáo viên">
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Giáo viên</th>
    <th>Trường</th>
    @foreach($months as $month)<th>Tháng {{ $month->month }}/{{ $month->year }}</th>@endforeach
</tr></thead><tbody>
@forelse($teachers as $teacher)
@php $tRewards = $rewardsByTeacher->get($teacher->id, collect()); @endphp
<tr>
    <td><strong>{{ $teacher->name }}</strong><div class="muted">{{ $teacher->phone }}</div></td>
    <td>{{ $teacher->school?->name ?? '—' }}</td>
    @foreach($months as $month)
        @php $key = $month->format('Y-m'); $row = $tRewards->firstWhere('month', $key); @endphp
        <td>@if($row && $row->good_count > 0)<strong>{{ number_format($row->good_count * $amount, 0, ',', '.') }}đ</strong><div class="muted">{{ $row->good_count }} lượt</div>@else<span class="muted">—</span>@endif</td>
    @endforeach
</tr>
@empty<tr><td colspan="{{ 2 + $months->count() }}" class="empty">Chưa có dữ liệu thưởng</td></tr>@endforelse
</tbody></table></div>{{ $teachers->links() }}</div>
@endsection
