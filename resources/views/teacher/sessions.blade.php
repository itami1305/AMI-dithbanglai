@extends('teacher.layout')
@section('title', 'Lịch dạy')
@section('content')
@php($keep = array_filter(['type' => $type?->value, 'teacher' => $teacher->isManager() ? $teacherId : null, 'tuan' => $from->toDateString()]))
<div class="top"><div><div class="eyebrow">{{ $teacher->isManager() ? 'Ca dạy của cả trường' : 'Ca dạy của tôi' }}</div><h1>Lịch dạy</h1></div><div class="top-actions"><a class="btn gh" href="{{ route('teacher.templates.index') }}">Ca mẫu hằng tuần</a><a class="btn" data-modal-url href="{{ route('teacher.sessions.create', array_filter(['type' => $type?->value])) }}">+ Khai ca</a></div></div>
<nav class="chips" aria-label="Lọc theo loại buổi">
    <a href="{{ route('teacher.sessions.index', array_diff_key($keep, ['type' => 0])) }}" @class(['chip', 'on' => ! $type])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\TrainingType::cases() as $case)<a href="{{ route('teacher.sessions.index', ['type' => $case->value] + $keep) }}" @class(['chip', 'on' => $type === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
</nav>
@if($teacher->isManager())<form class="bar" method="get">@if($type)<input type="hidden" name="type" value="{{ $type->value }}">@endif<input type="hidden" name="tuan" value="{{ $from->toDateString() }}">
    <select name="teacher" aria-label="Lọc theo giáo viên" data-select-filter="Tìm giáo viên"><option value="">Mọi giáo viên</option>@foreach($teachers as $item)<option value="{{ $item->id }}" @selected($teacherId === $item->id)>{{ $item->name }}{{ $item->id === $teacher->id ? ' (tôi)' : '' }}</option>@endforeach</select>
    <button class="btn" type="submit">Lọc</button></form>@endif
<div class="card">
    <div class="card-head week-head"><h2>{{ $from->format('d/m') }} - {{ $from->copy()->addDays(6)->format('d/m/Y') }}</h2><nav class="week-nav" aria-label="Chọn tuần">
        <a class="btn gh sm" href="{{ route('teacher.sessions.index', ['tuan' => $from->copy()->subWeek()->toDateString()] + $keep) }}">← Tuần trước</a>
        <a class="btn gh sm" href="{{ route('teacher.sessions.index', array_diff_key($keep, ['tuan' => 0])) }}">Tuần này</a>
        <a class="btn gh sm" href="{{ route('teacher.sessions.index', ['tuan' => $from->copy()->addWeek()->toDateString()] + $keep) }}">Tuần sau →</a>
    </nav></div>
    <div class="week">
        @foreach(\App\Models\SessionTemplate::WEEKDAYS as $weekday => $label)
        @php($day = $from->copy()->addDays($weekday - 1))
        @php($items = $days->get($day->toDateString(), collect()))
        <section @class(['week-day', 'today' => $day->isToday(), 'blank' => $items->isEmpty()])>
            <h3>{{ $label }} <small>{{ $day->format('d/m') }}</small></h3>
            @forelse($items as $session)
            @php($state = \App\Http\Controllers\Teacher\SessionController::STATES[$session->state()])
            @php($held = $session->bookings->filter(fn ($booking) => in_array($booking->status, \App\Enums\BookingStatus::HOLDING, true)))
            @php($waiting = $held->where('status', \App\Enums\BookingStatus::Pending)->count())
            @php($unrecorded = $session->state() === 'finished' ? $held->where('status', \App\Enums\BookingStatus::Confirmed)->count() : 0)
            <a class="week-slot" data-modal-url href="{{ route('teacher.sessions.show', $session->id) }}">
                <strong>{{ $session->starts_at->format('H:i') }} - {{ $session->ends_at->format('H:i') }}</strong>
                <span>{{ $session->type->label() }} · {{ $held->count() }}/{{ $session->capacity }}</span>
                @if($teacher->isManager() && $teacherId === 0)<span class="muted">{{ $session->teacher->name }}</span>@endif
                @if($session->vehicle)<span class="muted">Xe {{ $session->vehicle->plate }}</span>@endif
                @if($session->capacity <= 5 && $held->isNotEmpty())<span class="muted">{{ $held->pluck('student.name')->implode(', ') }}</span>@endif
                @if($waiting > 0)<span class="tag t-w">{{ $waiting }} chờ xác nhận</span>@elseif($unrecorded > 0)<span class="tag t-w">Chưa ghi kết quả</span>@elseif($session->state() !== 'upcoming')<span class="tag {{ $state[0] }}">{{ $state[1] }}</span>@endif
            </a>
            @empty<p class="muted">Không có ca</p>@endforelse
        </section>
        @endforeach
    </div>
</div>
@endsection
