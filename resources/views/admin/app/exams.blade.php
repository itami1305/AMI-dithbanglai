@extends('admin.layout')
@section('title', 'Kỳ thi học viên')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Kỳ thi học viên</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('admin.app-exams.create') }}">+ Tạo kỳ thi</a></div></div>
<p class="muted">Kỳ thi xếp cho học viên AMI và hiện trên app. Lịch thi công khai trên website nằm ở mục Lịch thi.</p>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('admin.app-exams.index') }}" @class(['chip', 'on' => ! $status])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\ExamEventStatus::cases() as $case)<a href="{{ route('admin.app-exams.index', ['status' => $case->value]) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
</nav>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Kỳ thi</th><th>Thời gian, địa điểm</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($exams as $exam)
<tr>
    <td><strong>{{ $exam->name }}</strong><div>Hạng {{ $exam->license_class_code }} · {{ $exam->registrations_count }} học viên</div><div class="muted">{{ $exam->school->name }}</div></td>
    <td>{{ $exam->starts_at->format('H:i, d/m/Y') }}<div class="muted">{{ $exam->location }}</div></td>
    <td><span class="tag {{ $exam->status->tone() }}">{{ $exam->status->label() }}</span>@if($exam->creator)<div class="muted">GV {{ $exam->creator->name }} tạo</div>@endif</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.app-exams.edit', $exam) }}" aria-label="Mở {{ $exam->name }}">Mở</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có kỳ thi phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $exams->links() }}</div>
@endsection
