@extends('admin.layout')
@section('title', 'Mẹo thi')
@section('content')
<div class="top"><div><div class="eyebrow">Website</div><h1>Mẹo thi</h1></div></div>
<p class="muted">Danh sách mẹo hiển thị thành các thẻ trên trang <a href="{{ route('tips') }}" target="_blank" rel="noopener">Mẹo thi</a>. Video mẹo thi hiển thị ở trang Mẹo thi và mục "{{ $kind->label() }}" trên trang chủ.</p>

<div class="card">
    <div class="card-head"><h2>Danh sách mẹo</h2><a class="btn" href="{{ route('admin.tips.create') }}" data-modal-url>+ Thêm mẹo</a></div>
    <div class="table-wrap"><table class="tips-table"><thead><tr><th>Mẹo</th><th>Thứ tự</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
    @forelse($tips as $tip)
    <tr>
        <td><strong>{{ $tip->title }}</strong><span class="tag video-status-inline {{ $tip->is_active ? 't-ok' : 't-w' }}">{{ $tip->is_active ? 'Đang hiện' : 'Đang ẩn' }}</span><div class="muted tip-excerpt">{{ \Illuminate\Support\Str::limit(\App\Support\SafeHtml::text(preg_replace('~</(p|li)>~', '$0 ', $tip->content)), 140) }}</div></td>
        <td>{{ $tip->sort_order }}</td>
        <td><span class="tag {{ $tip->is_active ? 't-ok' : 't-w' }}">{{ $tip->is_active ? 'Đang hiện' : 'Đang ẩn' }}</span></td>
        <td><div class="row-actions">
            <a class="btn gh icon-btn" data-modal-url href="{{ route('admin.tips.edit', $tip) }}" aria-label="Sửa mẹo {{ $tip->title }}" title="Sửa"><x-admin.icon name="edit" /></a>
            <form method="post" action="{{ route('admin.tips.destroy', $tip) }}" onsubmit="return confirm('Xóa mẹo này?')">@csrf @method('DELETE')<button class="btn danger icon-btn" type="submit" aria-label="Xóa mẹo {{ $tip->title }}" title="Xóa"><x-admin.icon name="trash" /></button></form>
        </div></td>
    </tr>
    @empty<tr><td colspan="4" class="empty">Chưa có mẹo nào.</td></tr>@endforelse
    </tbody></table></div>
</div>

<div class="card">
    <div class="card-head"><h2>{{ $kind->label() }}</h2><a class="btn" href="{{ route($kind->routePrefix().'create') }}" data-modal-url>+ Thêm video</a></div>
    @include('admin.videos.table')
</div>
@endsection
