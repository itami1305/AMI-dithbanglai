@extends('teacher.layout')
@section('title', 'Kỳ sát hạch')
@section('content')
<div class="top"><div><div class="eyebrow">Kỳ thi của trường</div><h1>Kỳ sát hạch</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.exams.create') }}">+ Đề xuất kỳ thi</a></div></div>
<p class="muted form-note">Bạn đề xuất kỳ thi và xếp học viên, AMI duyệt rồi báo lịch cho học viên. AMI nhập kết quả sau khi thi.</p>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('teacher.exams.index') }}" @class(['chip', 'on' => ! $status])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\ExamEventStatus::cases() as $case)<a href="{{ route('teacher.exams.index', ['status' => $case->value]) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
</nav>
<div class="card"><div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Kỳ thi</th><th>Thời gian, địa điểm</th><th>Học viên</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($exams as $exam)
<tr>
    <td><strong>{{ $exam->name }}</strong><div class="muted">Hạng {{ $exam->license_class_code }}</div></td>
    <td>{{ $exam->starts_at->format('H:i d/m/Y') }}<div class="muted">{{ $exam->location }}</div></td>
    <td>{{ $exam->registrations_count }} học viên<div class="muted">{{ $exam->creator ? $exam->creator->name.' đề xuất' : 'AMI tạo' }}</div><span class="tag {{ $exam->status->tone() }}">{{ $exam->status->label() }}</span></td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.exams.show', $exam->id) }}" aria-label="Mở {{ $exam->name }}">{{ $exam->status === \App\Enums\ExamEventStatus::Pending ? 'Xếp' : 'Mở' }}</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có kỳ thi phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $exams->links() }}</div>
@endsection
