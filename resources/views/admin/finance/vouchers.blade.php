@extends('admin.layout')
@section('title', 'Phiếu học phí')
@section('content')
<div class="top"><div><div class="eyebrow">Tài chính</div><h1>Phiếu học phí</h1></div></div>
<nav class="chips" aria-label="Loại phiếu">
    <a href="{{ route('admin.finance.vouchers', array_filter(['q' => $term, 'type' => 'charges'])) }}" @class(['chip', 'on' => $type === 'charges'])>Khoản phải đóng</a>
    <a href="{{ route('admin.finance.vouchers', array_filter(['q' => $term, 'type' => 'installments'])) }}" @class(['chip', 'on' => $type === 'installments'])>Đợt đóng theo kỳ</a>
</nav>
<form class="bar" method="get">
    <input type="hidden" name="type" value="{{ $type }}">
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại học viên" aria-label="Tìm học viên">
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Học viên</th>
    <th>Tên phiếu</th>
    <th>Số tiền</th>
    @if($type === 'installments')<th>Hạn đóng</th>@endif
    <th>Ngày tạo</th>
</tr></thead><tbody>
@forelse($rows as $row)
<tr>
    <td><strong>{{ $row->student->name }}</strong><div class="muted">{{ $row->student->phone }}</div></td>
    <td>{{ $row->name }}</td>
    <td><strong>{{ number_format($row->amount, 0, ',', '.') }}đ</strong></td>
    @if($type === 'installments')<td>{{ $row->due_date->format('d/m/Y') }}</td>@endif
    <td class="muted">{{ $row->created_at->format('d/m/Y') }}</td>
</tr>
@empty<tr><td colspan="{{ $type === 'installments' ? 5 : 4 }}" class="empty">Chưa có phiếu nào</td></tr>@endforelse
</tbody></table></div>{{ $rows->links() }}</div>
@endsection
