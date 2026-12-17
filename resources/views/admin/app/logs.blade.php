@extends('admin.layout')
@section('title', 'Nhật ký lỗi app')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Nhật ký lỗi app</h1></div></div>
<p class="muted">Lỗi app tự gửi về. Mã tra cứu khớp với request_id trong nhật ký lỗi của máy chủ.</p>
<form class="bar" method="get"><input name="q" value="{{ $term }}" placeholder="Tìm theo mã lỗi, nội dung, màn hình hoặc mã tra cứu" aria-label="Tìm lỗi app"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="app-table app-logs"><thead><tr><th>Lỗi</th><th>Nơi xảy ra</th><th>Thời gian</th></tr></thead><tbody>
@forelse($logs as $log)
<tr>
    <td><span class="tag {{ $log->level === 'error' ? 't-r' : 't-w' }}">{{ $log->code }}</span><div>{{ $log->message }}</div>@if($log->request_id)<div class="muted">Mã tra cứu {{ $log->request_id }}</div>@endif @if($log->stack)<details class="app-add"><summary>Chi tiết</summary><pre>{{ $log->stack }}</pre></details>@endif</td>
    <td>{{ $log->screen ?: '—' }}<div class="muted">{{ $log->action }}</div></td>
    <td>{{ $log->occurred_at->format('d/m/Y H:i:s') }}<div class="muted">{{ $log->account?->displayName() ?? 'Chưa đăng nhập' }}</div><div class="muted">{{ collect([$log->platform, $log->app_version])->filter()->implode(' · ') }}</div></td>
</tr>
@empty<tr><td colspan="3" class="empty">Chưa có lỗi nào</td></tr>@endforelse
</tbody></table></div>{{ $logs->links() }}</div>
@endsection
