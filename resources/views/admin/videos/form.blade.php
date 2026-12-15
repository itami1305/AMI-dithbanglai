@extends('admin.layout')
@section('title', $video->exists ? 'Sửa video' : 'Thêm video')
@section('content')
@php($modal = request()->boolean('modal'))
@php($previewId = \App\Models\Video::parseYoutubeId(old('youtube_url', $video->youtube_url)))
<div class="top"><div><div class="eyebrow">{{ $kind->label() }}</div><h1>{{ $video->exists ? $video->title : 'Thêm video mới' }}</h1></div></div>
@unless($modal)<p><a href="{{ $kind->indexRoute() }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><form class="admin-form" method="post" action="{{ $video->exists ? route($kind->routePrefix().'update', $video) : route($kind->routePrefix().'store') }}">
    @csrf @if($video->exists)@method('PUT')@endif
    @if($modal)<input type="hidden" name="modal" value="1">@endif
    <div class="form-grid">
        <label class="full">Tiêu đề <input name="title" value="{{ old('title', $video->title) }}" maxlength="150" required></label>
        <label class="full">Link YouTube <input name="youtube_url" value="{{ old('youtube_url', $video->youtube_url) }}" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." data-video-url><small class="muted">Dán link video, link youtu.be, link Shorts hoặc mã video. Để trống thì trang chủ hiện "Sắp ra mắt".</small></label>
        <div class="full video-preview" data-video-preview @unless($previewId) hidden @endunless><img src="{{ $previewId ? "https://i.ytimg.com/vi/{$previewId}/hqdefault.jpg" : '' }}" alt="Ảnh xem trước video" data-video-preview-img></div>
        <label>Thứ tự hiển thị (số nhỏ hiện trước)<input type="number" name="sort_order" value="{{ old('sort_order', $video->sort_order) }}" min="0" max="65535" required></label>
        <label>Trạng thái <select name="is_active"><option value="1" @selected((string) old('is_active', (int) $video->is_active) === '1')>Hiện trên trang chủ</option><option value="0" @selected((string) old('is_active', (int) $video->is_active) === '0')>Ẩn</option></select></label>
    </div>
    <button class="btn" type="submit">{{ $video->exists ? 'Lưu thay đổi' : 'Thêm mới' }}</button>
</form></div>
@push('scripts')
<script>
    // Xem trước ảnh bìa khi dán link YouTube (máy chủ vẫn kiểm tra link khi lưu).
    (() => {
        const input = document.querySelector('[data-video-url]');
        const box = document.querySelector('[data-video-preview]');
        const img = document.querySelector('[data-video-preview-img]');
        const parse = (value) => {
            value = value.trim();
            if (/^[A-Za-z0-9_-]{11}$/.test(value)) return value;
            const m = value.match(/^(?:https?:\/\/)?(?:(?:www\.|m\.)?youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$/i);
            return m ? m[1] : null;
        };
        input.addEventListener('input', () => {
            const id = parse(input.value);
            box.hidden = !id;
            if (id) img.src = `https://i.ytimg.com/vi/${id}/hqdefault.jpg`;
        });
    })();
</script>
@endpush
@endsection
