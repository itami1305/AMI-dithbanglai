@extends('admin.layout')
@section('title', 'Tạo lead')
@section('content')
@php($modal = request()->boolean('modal'))
<div class="top"><div><div class="eyebrow">Nguồn: Tự tạo</div><h1>Tạo lead mới</h1></div></div>
@unless($modal)<p><a href="{{ route('admin.leads.index') }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><form class="admin-form lead-form" method="post" action="{{ route('admin.leads.store') }}">
    @csrf @if($modal)<input type="hidden" name="modal" value="1">@endif
    <div class="form-grid">
        <label>Họ tên <input name="name" value="{{ old('name') }}" maxlength="100" required autofocus></label>
        <label>Số điện thoại <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" required placeholder="0912 345 678"></label>
        <label>Email <input type="email" name="email" value="{{ old('email') }}" maxlength="255"></label>
        <label>Khóa học
            <select name="course" data-select-filter="Tìm khóa học"><option value="">Chưa chọn</option>@foreach($courses as $course)<option value="{{ $course->slug }}" @selected(old('course') === $course->slug)>{{ $course->name }}</option>@endforeach</select>
        </label>
        <label>Quan tâm <input name="interest" value="{{ old('interest') }}" maxlength="100" placeholder="Hạng B, học cuối tuần..."></label>
        <label>Người phụ trách
            <select name="assigned_admin_id" data-select-filter="Tìm người phụ trách"><option value="">Chưa phân công</option>@foreach($admins as $admin)<option value="{{ $admin->id }}" @selected((string) old('assigned_admin_id', $currentAdminId) === (string) $admin->id)>{{ $admin->name }}</option>@endforeach</select>
        </label>
        @include('admin.partials.address-fields', ['record' => null])
        <label class="full">Ghi chú ban đầu <textarea name="note" rows="3" maxlength="1000" placeholder="Khách gọi hotline, giới thiệu từ học viên cũ...">{{ old('note') }}</textarea></label>
    </div>
    <div><button class="btn" type="submit">Tạo lead</button></div>
</form></div>
@endsection
