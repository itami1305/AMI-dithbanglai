@extends('admin.layout')
@section('title', 'Tổng quan')
@section('content')
<div class="top"><h1>Tổng quan</h1><div class="user">{{ auth('admin')->user()->name }} <div class="av">{{ mb_substr(auth('admin')->user()->name, 0, 1) }}</div></div></div>
<div class="stats">
    <div class="card stat"><span>Đăng ký tư vấn</span><b>{{ $leadCount }}</b><span>Yêu cầu đã nhận</span></div>
        <div class="card stat"><span>Khóa học đang mở</span><b>{{ $courseCount }}</b><span>Đang hoạt động</span></div>
        <div class="card stat"><span>Lịch thi sắp tới</span><b>{{ $scheduleCount }}</b><span>Từ hôm nay</span></div>
        <div class="card stat"><span>Đăng ký tháng này</span><b>{{ $months->last()['count'] }}</b><span>Yêu cầu tư vấn</span></div>
</div>
<div class="grid2">
    <div class="card"><h2>Đăng ký tư vấn theo tháng</h2><div class="chart" role="img" aria-label="Số đăng ký theo tháng">@foreach($months as $month)<div style="height:{{ max(2, round($month['count'] / $maxRegistrations * 100)) }}%" data-m="{{ $month['label'] }}" title="{{ $month['count'] }} đăng ký"></div>@endforeach</div></div>
        <div class="card"><h2>Kỳ thi sắp tới</h2><table><tbody>@forelse($upcomingSchedules as $schedule)<tr><td>{{ $schedule->school->name }}</td><td>{{ $schedule->date->format('d/m') }}</td></tr>@empty<tr><td class="empty">Chưa có lịch thi sắp tới</td></tr>@endforelse</tbody></table></div>
</div>
<div class="card" style="margin-top:18px"><h2>Đăng ký tư vấn mới</h2><div class="table-wrap"><table><thead><tr><th>Họ tên</th><th>Quan tâm</th><th>Ngày đăng ký</th></tr></thead><tbody>@forelse($recentLeads as $lead)<tr><td>{{ $lead->name }}</td><td>{{ $lead->interest }}</td><td>{{ $lead->created_at->format('d/m/Y') }}</td></tr>@empty<tr><td colspan="3" class="empty">Chưa có đăng ký</td></tr>@endforelse</tbody></table></div></div>
@endsection
