@extends('admin.layout')
@section('title', $setting->exists ? 'Sửa cấu hình' : 'Thêm cấu hình')
@section('content')
@php
    $modal = request()->boolean('modal');
    $selected = $setting->exists ? $setting->type : (\App\Enums\SettingType::tryFrom((string) old('type')) ?? \App\Enums\SettingType::Text);
@endphp
<div class="top"><div><div class="eyebrow">Cấu hình website</div><h1>{{ $setting->exists ? $setting->label() : 'Thêm cấu hình mới' }}</h1></div></div>
@unless($modal)<p><a href="{{ route('admin.settings.index') }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><form class="admin-form setting-form" method="post" enctype="multipart/form-data" action="{{ $setting->exists ? route('admin.settings.update', $setting) : route('admin.settings.store') }}">
    @csrf @if($setting->exists)@method('PUT')@endif
    @if($modal)<input type="hidden" name="modal" value="1">@endif
    <div class="form-grid">
        @if($setting->exists)
            <p class="full muted">Mã: <code>{{ $setting->key }}</code> · Loại: <span class="tag t-r">{{ $setting->type->label() }}</span></p>
            @include('admin.settings.value-field', ['type' => $setting->type])
        @else
            <label>Mã <input name="key" value="{{ old('key') }}" maxlength="50" pattern="[a-z][a-z0-9_]*" required placeholder="vd: primary_color"><small class="muted">Chữ thường không dấu, số và dấu gạch dưới</small></label>
            <label>Loại dữ liệu
                <select name="type" required data-setting-type>
                    @foreach($types as $case)<option value="{{ $case->value }}" @selected($selected === $case)>{{ $case->label() }}</option>@endforeach
                </select>
            </label>
            @foreach($types as $case)
                @include('admin.settings.value-field', ['type' => $case, 'disabled' => $case !== $selected])
            @endforeach
        @endif
    </div>
    <button class="btn" type="submit">{{ $setting->exists ? 'Lưu thay đổi' : 'Thêm mới' }}</button>
</form></div>
@endsection
