@extends('admin.layout')
@section('title', $tip->exists ? 'Sửa mẹo' : 'Thêm mẹo')
@section('content')
@php($modal = request()->boolean('modal'))
<div class="top"><div><div class="eyebrow">Mẹo thi</div><h1>{{ $tip->exists ? $tip->title : 'Thêm mẹo mới' }}</h1></div></div>
@unless($modal)<p><a href="{{ route('admin.tips.index') }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><form class="admin-form" method="post" action="{{ $tip->exists ? route('admin.tips.update', $tip) : route('admin.tips.store') }}">
    @csrf @if($tip->exists)@method('PUT')@endif
    @if($modal)<input type="hidden" name="modal" value="1">@endif
    <div class="form-grid">
        <label class="full">Tiêu đề <input name="title" value="{{ old('title', $tip->title) }}" maxlength="200" required></label>
        <div class="full">
            <span class="field-label" id="tip-content-label">Nội dung</span>
            <textarea name="content" rows="10" required data-html-editor aria-labelledby="tip-content-label">{{ old('content', $tip->content) }}</textarea>
            <small class="muted">Dùng thanh công cụ để in đậm, in nghiêng, tạo danh sách. Chỉ giữ định dạng đơn giản; liên kết, ảnh và màu chữ sẽ bị bỏ khi lưu.</small>
        </div>
        <label>Thứ tự hiển thị (số nhỏ hiện trước) <input type="number" name="sort_order" value="{{ old('sort_order', $tip->sort_order) }}" min="0" max="65535" required></label>
        <label>Trạng thái <select name="is_active"><option value="1" @selected((string) old('is_active', (int) $tip->is_active) === '1')>Hiện trên trang Mẹo thi</option><option value="0" @selected((string) old('is_active', (int) $tip->is_active) === '0')>Ẩn</option></select></label>
    </div>
    <button class="btn" type="submit">{{ $tip->exists ? 'Lưu thay đổi' : 'Thêm mới' }}</button>
</form></div>
@endsection
