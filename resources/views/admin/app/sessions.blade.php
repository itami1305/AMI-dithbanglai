@extends('admin.layout')
@section('title', 'Ca học')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Ca học</h1></div></div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="bar" method="get">
    <input type="date" name="date" value="{{ $date }}" aria-label="Lọc theo ngày">
    <select name="teacher" aria-label="Lọc theo giáo viên"><option value="">Mọi giáo viên</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected((string) $teacherId === (string) $teacher->id)>{{ $teacher->name }}</option>@endforeach</select>
    <button class="btn" type="submit">Lọc</button>
</form>
@php($states = ['upcoming' => ['t-n', 'Sắp tới'], 'in_progress' => ['t-w', 'Đang diễn ra'], 'finished' => ['t-ok', 'Đã kết thúc'], 'cancelled' => ['t-r', 'Đã hủy']])
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Thời gian</th><th>Giáo viên</th><th>Học viên</th><th>Trạng thái</th></tr></thead><tbody>
@forelse($sessions as $session)
<tr>
    <td><strong>{{ $session->starts_at->format('d/m/Y') }}</strong><div>{{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}</div><div class="muted">{{ $session->type->label() }}{{ $session->content ? ' · '.$session->content : '' }}</div></td>
    <td>{{ $session->teacher->name }}<div class="muted">{{ $session->teacher->school->name }}</div><div class="muted">{{ $session->location }}</div></td>
    <td>@forelse($session->bookings as $booking)<div class="app-booking">{{ $booking->student->name }} <span class="tag {{ $booking->status->tone() }}">{{ $booking->status->label() }}</span></div>@empty<span class="muted">Chưa có ai đặt</span>@endforelse<div class="muted">Sức chứa {{ $session->capacity }}</div></td>
    <td><span class="tag {{ $states[$session->state()][0] }}">{{ $states[$session->state()][1] }}</span>
        @if($session->state() === 'upcoming')<details class="app-add"><summary>Hủy ca</summary><form class="admin-form" method="post" action="{{ route('admin.app-sessions.cancel', $session) }}">@csrf<label>Lý do <input name="reason" maxlength="200" required></label><button class="btn danger sm" type="submit">Hủy ca</button></form></details>@endif</td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có ca học phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $sessions->links() }}</div>
@endsection
