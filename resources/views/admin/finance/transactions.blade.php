@extends('admin.layout')
@section('title', 'Giao dịch thanh toán')
@section('content')
<div class="top"><div><div class="eyebrow">Tài chính</div><h1>Giao dịch thanh toán</h1></div></div>
<form class="bar" method="get">
    <select name="method" aria-label="Lọc hình thức">
        <option value="">Mọi hình thức</option>
        @foreach(\App\Models\StudentPayment::METHODS as $value => $label)
            <option value="{{ $value }}" @selected($method === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên hoặc số điện thoại học viên" aria-label="Tìm học viên">
    <button class="btn" type="submit">Lọc</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr>
    <th>Học viên</th>
    <th>Hình thức</th>
    <th>Số tiền</th>
    <th>Ngày thu</th>
    <th>Ghi chú</th>
</tr></thead><tbody>
@forelse($transactions as $tx)
<tr>
    <td><strong>{{ $tx->student->name }}</strong><div class="muted">{{ $tx->student->phone }}</div></td>
    <td><span @class(['tag', 't-ok' => $tx->method === 'transfer', 't-n' => $tx->method === 'cash', 't-w' => $tx->method === 'adjustment'])>{{ \App\Models\StudentPayment::METHODS[$tx->method] ?? $tx->method }}</span></td>
    <td @class(['muted' => $tx->amount < 0])><strong>{{ number_format($tx->amount, 0, ',', '.') }}đ</strong></td>
    <td>{{ $tx->paid_at->format('d/m/Y') }}</td>
    <td class="muted">{{ $tx->note ?: '—' }}</td>
</tr>
@empty<tr><td colspan="5" class="empty">Chưa có giao dịch nào</td></tr>@endforelse
</tbody></table></div>{{ $transactions->links() }}</div>
@endsection
