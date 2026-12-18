@extends('teacher.layout')
@section('title', 'Giáo viên')
@section('content')
<div class="top"><div><div class="eyebrow">Giáo viên của trường</div><h1>Giáo viên</h1></div></div>
<p class="muted form-note">Giáo viên tự đăng ký trên app và chọn trường, sau đó bạn duyệt ở đây. Chưa duyệt thì giáo viên chưa khai ca và chưa xem được học viên.</p>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('teacher.teachers.index', array_filter(['q' => $term])) }}" @class(['chip', 'on' => ! $status])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\TeacherStatus::cases() as $case)<a href="{{ route('teacher.teachers.index', array_filter(['q' => $term, 'status' => $case->value])) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
    @if($permit)<a href="{{ route('teacher.teachers.index') }}" class="chip on">Giấy phép sắp hết hạn · bỏ lọc</a>@endif
</nav>
<form class="bar" method="get">@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif<input name="q" value="{{ $term }}" placeholder="Tìm theo tên, số điện thoại hoặc biển số xe" aria-label="Tìm giáo viên"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="app-table school-people"><thead><tr><th>Giáo viên</th><th>Hạng dạy, xe</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($teachers as $teacher)
<tr>
    <td><strong>{{ $teacher->name }}</strong><div>{{ $teacher->phone }}</div></td>
    <td>Hạng {{ implode(', ', $teacher->license_classes ?? []) ?: 'chưa khai' }}<div class="muted">{{ collect([$teacher->vehicle_plate, $teacher->vehicle_type])->filter()->implode(' · ') ?: 'Chưa có xe' }}</div></td>
    <td><span class="tag {{ $teacher->status->tone() }}">{{ $teacher->status->label() }}</span><div class="muted">{{ $teacher->isManager() ? $teacher->position->label() : $teacher->sessions_count.' ca dạy' }}</div>@if($teacher->teaching_permit_expires_on?->lessThanOrEqualTo(today()->addDays(\App\Models\TrainingVehicle::WARNING_DAYS)))<div class="muted">Giấy phép dạy</div>@include('teacher.partials.permit-tag')@endif</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.teachers.show', $teacher->id) }}" aria-label="Mở {{ $teacher->name }}">{{ $teacher->status === \App\Enums\TeacherStatus::Pending ? 'Duyệt' : 'Mở' }}</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có giáo viên phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $teachers->links() }}</div>
@endsection
