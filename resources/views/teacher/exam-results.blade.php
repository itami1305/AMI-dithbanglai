@extends('teacher.layout')
@section('title', 'Kết quả sát hạch')
@section('content')
<div class="top"><div><div class="eyebrow">Học viên của trường</div><h1>Kết quả sát hạch</h1></div></div>
<form class="bar" method="get"><input name="q" value="{{ $term }}" placeholder="Tìm theo tên học viên hoặc kỳ thi" aria-label="Tìm kết quả">
    <select name="class" aria-label="Lọc theo hạng"><option value="">Mọi hạng</option>@foreach($classes as $item)<option value="{{ $item }}" @selected($class === $item)>Hạng {{ $item }}</option>@endforeach</select><button class="btn" type="submit">Lọc</button></form>
<div class="card"><div class="table-wrap"><table class="app-table result-table"><thead><tr><th>Học viên</th><th>Kỳ thi</th><th>Từng phần</th><th>Kết quả</th></tr></thead><tbody>
@forelse($registrations as $registration)
@php($outcome = \App\Http\Controllers\Teacher\ExamController::OUTCOMES[$registration->outcome()])
<tr>
    <td><strong>{{ $registration->student->name }}</strong><div class="muted">{{ $registration->student->enrollment?->course_code }}</div></td>
    <td>{{ $registration->event->name }}<div class="muted">{{ $registration->event->starts_at->format('d/m/Y') }} · hạng {{ $registration->event->license_class_code }}</div></td>
    <td>@foreach(\App\Models\ExamRegistration::PARTS as $key => $label)<div>{{ $label }}: {{ \App\Models\ExamRegistration::RESULTS[$registration->results[$key] ?? ''] ?? 'chưa có' }}</div>@endforeach</td>
    <td><span class="tag {{ $outcome[0] }}">{{ $outcome[1] }}</span></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có kết quả phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $registrations->links() }}</div>
<p class="muted">AMI nhập kết quả sau khi thi. Thấy sai thì liên hệ AMI để sửa.</p>
@endsection
