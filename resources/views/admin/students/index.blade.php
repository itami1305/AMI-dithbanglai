@extends('admin.layout')
@section('title', 'Hồ sơ học viên')
@section('content')
<div class="top"><div><div class="eyebrow">Học viên</div><h1>Hồ sơ học viên</h1></div><a class="btn gh" href="{{ route('admin.leads.index') }}">Lead tư vấn</a></div>
<form class="bar" method="get"><input name="q" value="{{ $term }}" placeholder="Tìm theo tên, số điện thoại hoặc email" aria-label="Tìm hồ sơ học viên"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="students-table"><thead><tr><th>Học viên</th><th>Nhu cầu</th><th>Trạng thái</th><th>Nguồn</th></tr></thead><tbody>
@forelse ($students as $student)
<tr>
    <td><strong>{{ $student->name }}</strong><div>{{ $student->phone }}</div>@if($student->email)<div class="muted">{{ $student->email }}</div>@endif</td>
    <td>{{ $student->license_interest ?: '—' }}@if($student->fullAddress())<div class="muted">{{ $student->fullAddress() }}</div>@endif</td>
    <td><span class="tag t-n">{{ $student->statusLabel() }}</span><div class="muted">Tạo {{ $student->created_at->format('d/m/Y') }}@if($student->creator) · {{ $student->creator->name }}@endif</div></td>
    <td>@if($student->lead_id)<a class="btn gh sm" data-modal-url href="{{ route('admin.leads.show', $student->lead_id) }}">Lead #{{ $student->lead_id }}</a>@else<span class="muted">Tạo trực tiếp</span>@endif</td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có hồ sơ học viên</td></tr>@endforelse
</tbody></table></div>{{ $students->links() }}</div>
@endsection
