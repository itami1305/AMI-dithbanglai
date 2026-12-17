@extends('admin.layout')
@section('title', 'Hồ sơ học viên')
@section('content')
<div class="top"><div><div class="eyebrow">Học viên</div><h1>Hồ sơ học viên</h1></div><a class="btn gh" href="{{ route('admin.leads.index') }}">Lead tư vấn</a></div>
<form class="bar" method="get"><input name="q" value="{{ $term }}" placeholder="Tìm theo tên, số điện thoại hoặc email" aria-label="Tìm hồ sơ học viên"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="students-table"><thead><tr><th>Học viên</th><th>Nhu cầu</th><th>Trạng thái</th><th>Tiến độ</th><th>App, nguồn</th></tr></thead><tbody>
@forelse ($students as $student)
<tr>
    <td><strong>{{ $student->name }}</strong><div>{{ $student->phone }}</div>@if($student->email)<div class="muted">{{ $student->email }}</div>@endif</td>
    <td>{{ $student->license_interest ?: '—' }}@if($student->fullAddress())<div class="muted">{{ $student->fullAddress() }}</div>@endif</td>
    <td><span class="tag t-n">{{ $student->statusLabel() }}</span>@unless($student->charges_exists) <span class="tag t-r">Chưa lập học phí</span>@endunless<div class="muted">Tạo {{ $student->created_at->format('d/m/Y') }}@if($student->creator) · {{ $student->creator->name }}@endif</div></td>
    <td>@php
        $totalCharge = (int) $student->charges_sum_amount;
        $totalPaid = (int) $student->payments_sum_amount;
        $debt = max(0, $totalCharge - $totalPaid);
        $quota = $student->enrollment?->session_quota;
        $done = $student->completed_bookings_count;
        $enrollStatus = $student->enrollment?->status;
    @endphp
    @if($student->enrollment)
        @if($quota)
            @php($pct = min(100, $quota > 0 ? (int) round($done / $quota * 100) : 0))
            <div class="muted" style="font-size:12px;margin-bottom:3px">{{ $done }}/{{ $quota }} buổi · {{ $pct }}%</div>
            <div style="height:4px;border-radius:2px;background:#e5e7eb;width:100%;min-width:80px"><div style="height:4px;border-radius:2px;background:{{ $pct >= 100 ? '#16a34a' : ($pct >= 85 ? '#ca8a04' : '#3b82f6') }};width:{{ $pct }}%"></div></div>
        @else
            <span class="tag t-n">{{ \App\Models\Enrollment::STATUSES[$enrollStatus] ?? $enrollStatus }}</span>
        @endif
    @else
        <span class="muted">Chưa ghi danh</span>
    @endif
    @if($totalCharge > 0)
        <div style="margin-top:4px;font-size:12px"><span class="muted">Học phí:</span> {{ number_format($totalCharge, 0, ',', '.') }}đ</div>
        <div style="font-size:12px"><span class="muted">Đã nộp:</span> {{ number_format($totalPaid, 0, ',', '.') }}đ</div>
        @if($debt > 0)<div style="font-size:12px;color:#b91c1c">Còn nợ: {{ number_format($debt, 0, ',', '.') }}đ</div>@else<div style="font-size:12px;color:#16a34a">Không nợ</div>@endif
    @elseif($student->charges_exists)
        <div class="muted" style="font-size:12px">Không nợ</div>
    @else
        <div style="font-size:12px"><span class="tag t-r">Chưa lập học phí</span></div>
    @endif
    </td>
    <td><div class="app-links"><a class="btn gh sm" data-modal-url href="{{ route('admin.students.app.show', $student) }}" aria-label="Dữ liệu app của {{ $student->name }}">Dữ liệu app</a>@if($student->lead_id)<a class="btn gh sm" data-modal-url href="{{ route('admin.leads.show', $student->lead_id) }}">Lead #{{ $student->lead_id }}</a>@else<span class="muted">Tạo trực tiếp</span>@endif</div></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có hồ sơ học viên</td></tr>@endforelse
</tbody></table></div>{{ $students->links() }}</div>
@endsection
