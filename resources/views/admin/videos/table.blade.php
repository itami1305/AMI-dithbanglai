{{-- Video table of one list. Requires $kind (VideoKind) and $videos. --}}
<div class="table-wrap"><table class="videos-table"><thead><tr><th>Video</th><th>Thứ tự</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($videos as $video)
<tr>
    <td><div class="video-cell">
        <span class="video-thumb">@if($video->youtubeId())<a href="https://www.youtube.com/watch?v={{ $video->youtubeId() }}" target="_blank" rel="noopener" aria-label="Xem trên YouTube: {{ $video->title }}"><img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy"></a>@else<img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy">@endif</span>
        <div><strong>{{ $video->title }}</strong><span class="tag video-status-inline {{ $video->is_active ? 't-ok' : 't-w' }}">{{ $video->is_active ? 'Đang hiện' : 'Đang ẩn' }}</span><div class="muted video-link">{{ $video->youtube_url ?: 'Chưa có link — hiện "Sắp ra mắt"' }}</div></div>
    </div></td>
    <td>{{ $video->sort_order }}</td>
    <td><span class="tag {{ $video->is_active ? 't-ok' : 't-w' }}">{{ $video->is_active ? 'Đang hiện' : 'Đang ẩn' }}</span></td>
    <td><div class="row-actions">
        <a class="btn gh icon-btn" data-modal-url href="{{ route($kind->routePrefix().'edit', $video) }}" aria-label="Sửa video {{ $video->title }}" title="Sửa"><x-admin.icon name="edit" /></a>
        <form method="post" action="{{ route($kind->routePrefix().'destroy', $video) }}" onsubmit="return confirm('Xóa video này?')">@csrf @method('DELETE')<button class="btn danger icon-btn" type="submit" aria-label="Xóa video {{ $video->title }}" title="Xóa"><x-admin.icon name="trash" /></button></form>
    </div></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có video nào. Trang chủ sẽ ẩn mục "{{ $kind->label() }}".</td></tr>@endforelse
</tbody></table></div>
