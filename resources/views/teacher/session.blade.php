@extends('teacher.layout')
@section('title', 'Ca dạy')
@section('content')
@php
    use App\Enums\BookingStatus;
    $state = $session->state();
    $modal = request()->boolean('modal') ? ['modal' => 1] : [];
    $held = $session->bookings->filter(fn ($booking) => in_array($booking->status, BookingStatus::HOLDING, true))->sortBy('student.name');
    $left = $session->bookings->reject(fn ($booking) => in_array($booking->status, BookingStatus::HOLDING, true));
    $unmarked = $held->where('status', BookingStatus::Confirmed);
    $started = in_array($state, ['in_progress', 'finished'], true);
@endphp
@include('admin.app.partials.head', ['eyebrow' => $session->type->label().($mine ? '' : ' · '.$session->teacher->name), 'heading' => $session->timeLabel(), 'back' => 'teacher.sessions.index', 'tag' => \App\Http\Controllers\Teacher\SessionController::STATES[$state]])
<div class="lead-layout">
    <div>
        <div class="card"><div class="card-head"><h2>Học viên</h2><span class="tag t-n">{{ $held->count() }}/{{ $session->capacity }} chỗ</span></div>
            <ul class="app-money people">@forelse($held as $booking)
                <li><span><strong>{{ $booking->student->name }}</strong><small class="muted">{{ collect(['Hạng '.$booking->student->enrollment?->license_class_code, $booking->student->enrollment?->course_code, $booking->latestResult?->present ? \App\Services\App\TrainingRules::number($booking->latestResult->hours).' giờ' : null, $booking->latestResult?->present && $session->type->hasDistance() ? \App\Services\App\TrainingRules::number((float) $booking->latestResult->km).' km' : null])->filter()->implode(' · ') }}</small></span>
                    <span class="tag {{ $booking->status->tone() }}">{{ $booking->status->label() }}</span>
                    @if($mine && $booking->status === BookingStatus::Pending && $state === 'upcoming')
                        <form method="post" action="{{ route('teacher.bookings.confirm', $booking->id) }}">@include('admin.partials.modal-field')<button class="btn sm" type="submit" aria-label="Xác nhận {{ $booking->student->name }}">Xác nhận</button></form>
                        <a class="btn gh sm" href="{{ route('teacher.bookings.show', ['booking' => $booking->id] + $modal) }}" aria-label="Từ chối {{ $booking->student->name }}">Từ chối</a>
                    @elseif($mine && $started && in_array($booking->status, BookingStatus::RECORDABLE, true))
                        <a class="btn {{ $booking->latestResult ? 'gh' : '' }} sm" href="{{ route('teacher.bookings.show', ['booking' => $booking->id] + $modal) }}" aria-label="Kết quả của {{ $booking->student->name }}">{{ $booking->latestResult ? 'Xem, sửa' : 'Ghi kết quả' }}</a>
                    @endif
                </li>
            @empty<li class="muted">Chưa có học viên nào</li>@endforelse</ul>
            @if($left->isNotEmpty())<details class="app-add"><summary>{{ $left->count() }} lượt đã hủy</summary><ul class="app-money">@foreach($left as $booking)<li><span>{{ $booking->student->name }}<small class="muted">{{ $booking->status_note }}</small></span><span class="tag t-n">{{ $booking->status->label() }}</span></li>@endforeach</ul></details>@endif
        </div>
        @if($mine && $started && ! $session->type->hasDistance() && $unmarked->isNotEmpty())
        <div class="card"><h2>Điểm danh cả lớp</h2><form class="admin-form" method="post" action="{{ route('teacher.sessions.attendance', $session->id) }}">@include('admin.partials.modal-field')
            <p class="muted">Đánh dấu người vắng. Người còn lại được ghi có mặt.</p>
            <div class="check-list">@foreach($unmarked as $booking)<label class="app-check"><input type="checkbox" name="absent[]" value="{{ $booking->id }}" @checked(in_array((string) $booking->id, array_map('strval', (array) old('absent', [])), true))> {{ $booking->student->name }} vắng</label>@endforeach</div>
            <div class="form-grid"><label>Số giờ học <input type="number" name="hours" value="{{ old('hours', $session->hours()) }}" min="0.1" max="24" step="0.1" required></label><label>Nhận xét chung <input name="comment" value="{{ old('comment') }}" maxlength="1000"></label></div>
            <div><button class="btn" type="submit">Lưu điểm danh {{ $unmarked->count() }} học viên</button></div>
        </form></div>
        @endif
        @if($mine && $state === 'upcoming' && $held->count() < $session->capacity)
        <div class="card"><h2>Xếp thêm học viên</h2>
            @if($students->isEmpty())<p class="muted">Không còn học viên nào để xếp.</p>
            @else<form class="admin-form" method="post" action="{{ route('teacher.sessions.assign', $session->id) }}">@include('admin.partials.modal-field')
                <label>Học viên <select name="student_ids[]" multiple data-multiselect-filter="Tìm học viên">@foreach($students as $student)<option value="{{ $student['id'] }}" @selected(in_array((string) $student['id'], array_map('strval', (array) old('student_ids', [])), true))>{{ $student['name'] }} · hạng {{ $student['license_class'] }}{{ $student['course_code'] ? ' · '.$student['course_code'] : '' }}</option>@endforeach</select></label>
                <div><button class="btn" type="submit">Xếp vào ca</button></div>
            </form>@endif
        </div>
        @endif
    </div>
    <div class="card"><h2>Thông tin ca</h2><dl class="detail-list one">
        @unless($mine)<div><dt>Giáo viên</dt><dd>{{ $session->teacher->name }}</dd></div>@endunless
        <div><dt>Địa điểm</dt><dd>{{ $session->location ?: 'Chưa khai' }}</dd></div>
        <div><dt>Nội dung</dt><dd>{{ $session->content ?: 'Chưa ghi' }}</dd></div>
        @if($session->type->hasDistance())<div><dt>Xe</dt><dd>{{ $session->vehicle?->plate ?? $session->teacher->vehicle_plate ?: 'Chưa gắn xe' }}</dd></div>@endif
        <div><dt>Hạn hủy của học viên</dt><dd>Trước {{ $session->cancel_hours }} giờ</dd></div>
    </dl>
        @if($mine && $state === 'in_progress')<form class="app-toggle" method="post" action="{{ route('teacher.sessions.finish', $session->id) }}">@include('admin.partials.modal-field')<button class="btn" type="submit">Kết thúc ca</button></form>@endif
        @if($mine && $state === 'upcoming')<details class="app-add" @if($errors->has('reason')) open @endif><summary>Hủy ca</summary><form class="admin-form" method="post" action="{{ route('teacher.sessions.cancel', $session->id) }}">@include('admin.partials.modal-field')<label>Lý do, học viên sẽ nhận được <input name="reason" value="{{ old('reason') }}" maxlength="200" required></label><button class="btn danger" type="submit">Xác nhận hủy ca</button></form></details>@endif
        @unless($mine)<p class="muted">Chỉ giáo viên phụ trách mới thay đổi được ca này.</p>@endunless
    </div>
</div>
@endsection
