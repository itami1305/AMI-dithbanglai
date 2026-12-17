@extends('admin.layout')
@section('title', 'Công nợ học phí')
@section('content')
<div class="top"><div><div class="eyebrow">Tài chính</div><h1>Công nợ học phí</h1></div></div>
<nav class="chips" aria-label="Lọc công nợ">
    <a href="{{ route('admin.finance.debts', array_filter(['q' => $term, 'filter' => 'debt'])) }}" @class(['chip', 'on' => $filter === 'debt'])>Còn nợ</a>
    <a href="{{ route('admin.finance.debts', array_filter(['q' => $term, 'filter' => 'all'])) }}" @class(['chip', 'on' => $filter === 'all'])>Tất cả có phí</a>
    <a href="{{ route('admin.finance.debts', array_filter(['q' => $term, 'filter' => 'unset'])) }}" @class(['chip', 'on' => $filter === 'unset'])>Chưa lập học phí</a>
</nav>
<form class="bar" method="get">
    <input type="hidden" name="filter" value="{{ $filter }}">
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại" aria-label="Tìm học viên">
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Học viên</th>
    <th>Trường</th>
    <th>Phải đóng</th>
    <th>Đã đóng</th>
    <th>Còn nợ</th>
</tr></thead><tbody>
@forelse($students as $student)
@php($debt = max(0, (int) $student->total_charges - (int) $student->total_payments))
<tr>
    <td><strong>{{ $student->name }}</strong><div class="muted">{{ $student->phone }}</div></td>
    <td>{{ $student->enrollment?->school?->name ?? '—' }}</td>
    <td>{{ $student->total_charges === null ? 'Chưa lập' : number_format((int) $student->total_charges, 0, ',', '.').'đ' }}</td>
    <td>{{ number_format((int) $student->total_payments, 0, ',', '.') }}đ</td>
    <td>@if($student->total_charges === null)<a class="btn gh sm" data-modal-url href="{{ route('admin.students.app.tuition.create', $student) }}" aria-label="Lập học phí cho {{ $student->name }}">Lập học phí</a>@else<span @class(['tag', 't-r' => $debt > 0, 't-ok' => $debt === 0])>{{ $debt > 0 ? number_format($debt, 0, ',', '.') .'đ' : 'Đã đủ' }}</span>@endif</td>
</tr>
@empty<tr><td colspan="5" class="empty">Không có học viên nào phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $students->links() }}</div>
@endsection
