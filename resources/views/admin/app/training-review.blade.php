@extends('admin.layout')
@section('title', 'Hồ sơ cần rà soát')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Quy định đào tạo</h1></div></div>
@include('admin.app.partials.rules-tabs', ['tab' => 'review', 'reviewCount' => $enrollments->total()])
<p class="muted rules-intro">Hệ thống chỉ liệt kê, không tự sửa. Mở hồ sơ để chọn khóa hoặc chương trình đào tạo. Hồ sơ cần chuyển sang bộ khác thì mở bộ đó và chuyển kèm lý do.</p>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Học viên</th><th>Khóa</th><th>Cần xem lại</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($enrollments as $enrollment)
<tr>
    <td><strong>{{ $enrollment->student->name }}</strong><div>{{ $enrollment->student->phone }}</div></td>
    <td>Hạng {{ $enrollment->license_class_code }}{{ $enrollment->course_code ? ' · '.$enrollment->course_code : '' }}<div class="muted">{{ $enrollment->school->name }}</div></td>
    <td>@foreach($reasons[$enrollment->id] as $reason)<div>{{ $reason }}</div>@endforeach</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.students.app.show', $enrollment->student) }}" aria-label="Mở hồ sơ {{ $enrollment->student->name }}">Mở hồ sơ</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Không có hồ sơ nào cần rà soát</td></tr>@endforelse
</tbody></table></div>{{ $enrollments->links() }}</div>
@endsection
