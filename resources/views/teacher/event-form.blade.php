@extends('teacher.layout')
@section('title', $event->exists ? $event->name : $kind->label())
@section('content')
@php($chip = $kind === \App\Enums\SchoolEventKind::Chip)
@include('admin.app.partials.head', ['eyebrow' => $kind->label(), 'heading' => $event->exists ? 'Sửa '.$event->name : 'Tạo '.$kind->unit(), 'backUrl' => $event->exists ? route('teacher.events.show', ['kind' => $kind->value, 'event' => $event->id] + (request()->boolean('modal') ? ['modal' => 1] : [])) : (request()->boolean('modal') ? null : route('teacher.events.index', ['kind' => $kind->value])), 'backLabel' => 'Quay lại', 'back' => 'teacher.home'])
<form class="admin-form school-form" method="post" action="{{ $event->exists ? route('teacher.events.update', ['kind' => $kind->value, 'event' => $event->id]) : route('teacher.events.store', ['kind' => $kind->value]) }}">@include('admin.partials.modal-field') @if($event->exists)@method('PUT')@endif
    <div class="card"><div class="form-grid">
        <label class="full">Tên <input name="name" value="{{ old('name', $event->name) }}" maxlength="150" required placeholder="{{ $chip ? 'Ví dụ: Chạy chip khóa B tháng 1' : 'Ví dụ: Tốt nghiệp hạng B đợt 1' }}"></label>
        <label>Hạng <select name="license_class_code" @required(! $chip)><option value="">{{ $chip ? 'Mọi hạng' : 'Chọn hạng' }}</option>@foreach($classes as $class)<option value="{{ $class }}" @selected(old('license_class_code', $event->license_class_code) === $class)>Hạng {{ $class }}</option>@endforeach</select></label>
        <label>Ngày <input type="date" name="date" value="{{ old('date', $event->starts_at?->format('Y-m-d')) }}" min="{{ today()->toDateString() }}" required></label>
        <label>Giờ bắt đầu <input type="time" name="start" value="{{ old('start', $event->starts_at?->format('H:i') ?? '07:30') }}" required></label>
        <label>Giờ kết thúc <input type="time" name="end" value="{{ old('end', $event->ends_at?->format('H:i') ?? '11:30') }}" required></label>
        <label>Sức chứa <input type="number" name="capacity" value="{{ old('capacity', $event->capacity) }}" min="1" max="500" @required($chip)>@unless($chip)<small class="muted">Để trống là không giới hạn</small>@endunless</label>
        @if($chip)<label>Số xe gắn chip <input type="number" name="vehicle_count" value="{{ old('vehicle_count', $event->vehicle_count) }}" min="1" max="100"></label>@endif
        <label class="full">Địa điểm <input name="location" value="{{ old('location', $event->location) }}" maxlength="200" required></label>
        <label class="full">Ghi chú nội bộ <input name="note" value="{{ old('note', $event->note) }}" maxlength="500"></label>
        @if($event->exists)<p class="muted full">Đổi giờ hoặc địa điểm thì học viên trong danh sách nhận được thông báo.</p>@endif
    </div></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $event->exists ? 'Lưu' : 'Tạo và xếp học viên' }}</button></div>
</form>
@endsection
