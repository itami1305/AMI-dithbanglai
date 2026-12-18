@extends('teacher.layout')
@section('title', $event->name)
@section('content')
@php
    $params = ['kind' => $kind->value, 'event' => $event->id];
    $modal = request()->boolean('modal') ? ['modal' => 1] : [];
    $state = $event->state();
    $entries = $event->entries->sortBy('student.name');
    $recorded = $entries->whereNotNull('result')->isNotEmpty();
    $free = $candidates->whereNull('issue');
    $blocked = $candidates->whereNotNull('issue');
@endphp
@include('admin.app.partials.head', ['eyebrow' => $kind->label().($event->license_class_code ? ' · hạng '.$event->license_class_code : ''), 'heading' => $event->name, 'backUrl' => $modal ? null : route('teacher.events.index', ['kind' => $kind->value]), 'backLabel' => 'Quay lại danh sách', 'back' => 'teacher.home', 'tag' => \App\Models\SchoolEvent::STATES[$state]])
<div class="lead-layout">
    <div>
        <div class="card"><div class="card-head"><h2>Học viên</h2><span class="tag t-n">{{ $entries->count() }}{{ $event->capacity ? '/'.$event->capacity : '' }}</span></div>
            @if($entries->isEmpty())<p class="muted">Chưa xếp học viên nào.</p>
            @elseif($event->recordable())<form class="admin-form" method="post" action="{{ route('teacher.events.results', $params) }}">@include('admin.partials.modal-field') @method('PUT')
                <ul class="app-money people">@foreach($entries as $entry)<li><span><strong>{{ $entry->student->name }}</strong><small class="muted">{{ $entry->student->enrollment?->course_code }}{{ $entry->edit_reason ? ' · đã sửa: '.$entry->edit_reason : '' }}</small></span><select name="results[{{ $entry->id }}]" aria-label="Kết quả của {{ $entry->student->name }}"><option value="">Chưa ghi</option>@foreach($kind->results() as $value => $label)<option value="{{ $value }}" @selected(old("results.{$entry->id}", $entry->result) === $value)>{{ $label }}</option>@endforeach</select></li>@endforeach</ul>
                @if($recorded)<label>Lý do sửa <input name="edit_reason" value="{{ old('edit_reason') }}" maxlength="255"><small class="muted">Bắt buộc khi đổi kết quả đã ghi</small></label>@endif
                <div><button class="btn" type="submit">Lưu kết quả</button></div></form>
            @else<ul class="app-money people">@foreach($entries as $entry)<li><span><strong>{{ $entry->student->name }}</strong><small class="muted">{{ $entry->student->enrollment?->course_code ?? 'Chưa có khóa' }}</small></span>@if($state === 'upcoming')<form method="post" action="{{ route('teacher.events.students.destroy', $params + ['entry' => $entry->id]) }}">@include('admin.partials.modal-field') @method('DELETE')<button class="btn gh sm" type="submit" aria-label="Bỏ {{ $entry->student->name }}">Bỏ</button></form>@endif</li>@endforeach</ul>@endif
        </div>
        @if($state === 'upcoming')<div class="card"><h2>Xếp thêm học viên</h2>
            @if($free->isEmpty())<p class="muted">Không còn học viên nào xếp được.</p>
            @else<form class="admin-form" method="post" action="{{ route('teacher.events.students.store', $params) }}">@include('admin.partials.modal-field')
                <label>Học viên <select name="student_ids[]" multiple data-multiselect-filter="Tìm học viên">@foreach($free as $row)<option value="{{ $row['id'] }}" @selected(in_array((string) $row['id'], array_map('strval', (array) old('student_ids', [])), true))>{{ $row['name'] }}{{ $row['course_code'] ? ' · '.$row['course_code'] : '' }}{{ $row['warning'] ? ' · '.$row['warning'] : '' }}</option>@endforeach</select></label>
                <div><button class="btn" type="submit">Xếp học viên</button></div></form>@endif
            @if($blocked->isNotEmpty())<details class="app-add"><summary>{{ $blocked->count() }} học viên chưa xếp được</summary><ul class="app-money">@foreach($blocked as $row)<li><span>{{ $row['name'] }}<small class="muted">{{ \Illuminate\Support\Str::ucfirst($row['issue']) }}</small></span></li>@endforeach</ul></details>@endif
        </div>@endif
    </div>
    <div class="card"><h2>Thông tin</h2><dl class="detail-list one">
        <div><dt>Thời gian</dt><dd>{{ $event->timeLabel() }}</dd></div>
        <div><dt>Địa điểm</dt><dd>{{ $event->location }}</dd></div>
        @if($event->vehicle_count)<div><dt>Số xe gắn chip</dt><dd>{{ $event->vehicle_count }}</dd></div>@endif
        @if($event->note)<div><dt>Ghi chú nội bộ</dt><dd>{{ $event->note }}</dd></div>@endif
        @if($event->cancel_reason)<div><dt>Lý do hủy</dt><dd>{{ $event->cancel_reason }}</dd></div>@endif
    </dl>
        @if($state === 'upcoming')<p class="app-toggle"><a class="btn gh sm" href="{{ route('teacher.events.edit', $params + $modal) }}">Sửa thông tin</a></p>@endif
        @if($event->cancelled_at === null && ! $recorded)<details class="app-add" @if($errors->has('reason')) open @endif><summary>Hủy {{ $kind->unit() }}</summary><form class="admin-form" method="post" action="{{ route('teacher.events.cancel', $params) }}">@include('admin.partials.modal-field')<label>Lý do, học viên sẽ nhận được <input name="reason" value="{{ old('reason') }}" maxlength="200" required></label><button class="btn danger" type="submit">Xác nhận hủy</button></form></details>@endif
    </div>
</div>
@endsection
