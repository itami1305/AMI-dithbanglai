@extends('teacher.layout')
@section('title', $kind->label())
@section('content')
<div class="top"><div><div class="eyebrow">Trường tổ chức</div><h1>{{ $kind->label() }}</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.events.create', ['kind' => $kind->value]) }}">+ Tạo {{ $kind->unit() }}</a></div></div>
<p class="muted form-note">{{ $kind === \App\Enums\SchoolEventKind::Chip ? 'Xếp lịch chạy sân gắn chip trước ngày thi và điểm danh. Không cộng vào giờ học của học viên.' : 'Thi tốt nghiệp do trường tổ chức cho các hạng ô tô. Kết quả ở đây để trường theo dõi, AMI vẫn xét điều kiện thi sát hạch riêng.' }}</p>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('teacher.events.index', ['kind' => $kind->value]) }}" @class(['chip', 'on' => ! $state])>Tất cả <b>{{ array_sum($counts) }}</b></a>
    @foreach(\App\Models\SchoolEvent::STATES as $key => $item)<a href="{{ route('teacher.events.index', ['kind' => $kind->value, 'state' => $key]) }}" @class(['chip', 'on' => $state === $key])>{{ $item[1] }} <b>{{ $counts[$key] }}</b></a>@endforeach
</nav>
<div class="card"><div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Tên</th><th>Thời gian, địa điểm</th><th>Học viên</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($events as $event)
@php($tag = \App\Models\SchoolEvent::STATES[$event->state()])
<tr>
    <td><strong>{{ $event->name }}</strong><div class="muted">{{ $event->license_class_code ? 'Hạng '.$event->license_class_code : 'Mọi hạng' }}{{ $event->vehicle_count ? ' · '.$event->vehicle_count.' xe' : '' }}</div></td>
    <td>{{ $event->timeLabel() }}<div class="muted">{{ $event->location }}</div></td>
    <td>{{ $event->entries_count }}{{ $event->capacity ? '/'.$event->capacity : '' }} học viên @if($event->recorded_count > 0)<div class="muted">{{ $event->good_count }} {{ $kind === \App\Enums\SchoolEventKind::Chip ? 'có mặt' : 'đỗ' }}, đã ghi {{ $event->recorded_count }}</div>@endif <span class="tag {{ $tag[0] }}">{{ $tag[1] }}</span></td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.events.show', ['kind' => $kind->value, 'event' => $event->id]) }}" aria-label="Mở {{ $event->name }}">Mở</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có {{ $kind->unit() }} nào phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $events->links() }}</div>
@endsection
