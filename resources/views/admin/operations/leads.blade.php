@extends('admin.layout')
@section('title', 'Đăng ký tư vấn')
@section('content')
<div class="top"><div><div class="eyebrow">Đăng ký tư vấn</div><h1>Học viên</h1></div><div class="user">{{ auth('admin')->user()->name }}<div class="av">{{ mb_substr(auth('admin')->user()->name, 0, 1) }}</div></div></div>
<form class="bar" method="get"><input name="q" value="{{ request('q') }}" placeholder="Tìm theo tên hoặc số điện thoại" aria-label="Tìm đăng ký tư vấn"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table><thead><tr><th>Họ tên</th><th>Liên hệ</th><th>Quan tâm</th><th>Ngày đăng ký</th><th>Chi tiết</th></tr></thead><tbody>
@forelse ($leads as $lead)
<tr><td><strong>{{ $lead->name }}</strong></td><td>{{ $lead->phone }}</td><td>{{ $lead->course ?: $lead->interest }} @if($lead->package)<div class="muted">{{ $lead->package }}</div>@endif</td><td>{{ $lead->created_at->format('d/m/Y') }}</td><td><button class="btn gh sm" type="button" data-lead-detail="{{ $lead->id }}">Xem</button></td></tr>
@empty<tr><td colspan="5" class="empty">Chưa có đăng ký tư vấn</td></tr>@endforelse
</tbody></table></div>{{ $leads->links() }}</div>
@foreach($leads as $lead)<dialog class="lead-dialog" id="lead-{{ $lead->id }}" aria-label="Chi tiết đăng ký {{ $lead->name }}"><div class="dialog-head"><h2>Chi tiết đăng ký</h2><button class="btn gh" type="button" data-close>Đóng</button></div><div class="dialog-body"><div class="detail-person"><div class="av">{{ mb_substr($lead->name, 0, 1) }}</div><div><h3>{{ $lead->name }}</h3><span class="muted">{{ $lead->created_at->format('d/m/Y H:i') }}</span></div></div><dl class="detail-list"><div><dt>Điện thoại</dt><dd>{{ $lead->phone }}</dd></div><div><dt>Quan tâm</dt><dd>{{ $lead->interest }}</dd></div><div><dt>Khóa học</dt><dd>{{ $lead->course ?: '—' }}</dd></div><div><dt>Gói học</dt><dd>{{ $lead->package ?: '—' }}</dd></div><div><dt>Nguồn</dt><dd>{{ $lead->source ?: '—' }}</dd></div><div><dt>Ghi chú</dt><dd>{{ $lead->note ?: '—' }}</dd></div></dl></div></dialog>@endforeach
@endsection
