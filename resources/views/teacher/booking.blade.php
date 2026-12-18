@extends('teacher.layout')
@section('title', $booking->student->name)
@section('content')
@php
    use App\Enums\BookingStatus;
    $session = $booking->session;
    $result = $booking->latestResult;
    $started = $session->starts_at->isPast() && $session->cancelled_at === null;
    $present = (string) old('present', $result ? (int) $result->present : 1);
@endphp
@include('admin.app.partials.head', ['eyebrow' => $session->type->label().' · '.$session->timeLabel(), 'heading' => $booking->student->name, 'backUrl' => route('teacher.sessions.show', ['session' => $session->id] + (request()->boolean('modal') ? ['modal' => 1] : [])), 'backLabel' => 'Về ca dạy', 'tag' => [$booking->status->tone(), $booking->status->label()]])
@if($booking->status === BookingStatus::Pending && $session->state() === 'upcoming')
<div class="card"><h2>Từ chối lượt đặt</h2><form class="admin-form" method="post" action="{{ route('teacher.bookings.reject', $booking->id) }}">@include('admin.partials.modal-field')
    <label>Lý do, học viên sẽ nhận được <input name="reason" value="{{ old('reason') }}" maxlength="200" required></label><div><button class="btn danger" type="submit">Từ chối</button></div></form></div>
@elseif($started && in_array($booking->status, BookingStatus::RECORDABLE, true))
<form class="admin-form" method="post" action="{{ route('teacher.bookings.record', $booking->id) }}">@include('admin.partials.modal-field')
    <div class="card"><h2>{{ $result ? 'Sửa kết quả' : 'Ghi kết quả' }}</h2><div class="form-grid">
        <label>Điểm danh <select name="present" required><option value="1" @selected($present === '1')>Có mặt</option><option value="0" @selected($present === '0')>Vắng mặt</option></select></label>
        <label>Số giờ học <input type="number" name="hours" value="{{ old('hours', $result?->hours ?: $session->hours()) }}" min="0.1" max="24" step="0.1"></label>
        @if($session->type->hasDistance())<label>Số km đã chạy <input type="number" name="km" value="{{ old('km', $result?->km) }}" min="0" max="2000" step="0.1"></label>@endif
        <label class="full">Nhận xét <textarea name="comment" maxlength="1000" rows="3">{{ old('comment', $result?->comment) }}</textarea></label>
        @if($result)<label class="full">Lý do sửa <input name="edit_reason" value="{{ old('edit_reason') }}" maxlength="255" required></label>@endif
        @if($errors->has('confirm_abnormal'))<div class="full warn-box"><label class="app-check"><input type="checkbox" name="confirm_abnormal" value="1" required> Tôi đã kiểm tra, số liệu trên là đúng</label></div>@endif
        <p class="muted full">Vắng mặt thì bỏ qua giờ và km. Số giáo viên ghi không phải số DAT chính thức.</p>
    </div></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $result ? 'Lưu bản sửa' : 'Lưu kết quả' }}</button></div>
</form>
@else<div class="card"><p class="muted">{{ $booking->status_note ?: ($booking->status === BookingStatus::Confirmed ? 'Ghi được kết quả khi ca bắt đầu.' : 'Lượt đặt này không còn thao tác được.') }}</p></div>@endif
@if($booking->results->count() > 1)<div class="card"><h2>Lịch sử ghi</h2><ul class="app-money">@foreach($booking->results->reverse() as $item)<li><span><strong>Lần {{ $item->version }}: {{ $item->present ? \App\Services\App\TrainingRules::number($item->hours).' giờ'.($session->type->hasDistance() ? ', '.\App\Services\App\TrainingRules::number((float) $item->km).' km' : '') : 'Vắng mặt' }}</strong><small class="muted">{{ $item->edit_reason ? 'Lý do sửa: '.$item->edit_reason : 'Bản đầu' }}</small></span><span class="muted">{{ $item->created_at->format('H:i d/m/Y') }}</span></li>@endforeach</ul></div>@endif
@endsection
