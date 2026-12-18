@extends('teacher.layout')
@section('title', 'Đề xuất kỳ thi')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Kỳ sát hạch', 'heading' => 'Đề xuất kỳ thi', 'back' => 'teacher.exams.index'])
<form class="admin-form school-form" method="post" action="{{ route('teacher.exams.store') }}">@include('admin.partials.modal-field')
    <div class="card"><div class="form-grid">
        <label class="full">Tên kỳ thi <input name="name" value="{{ old('name') }}" maxlength="150" required placeholder="Ví dụ: Sát hạch hạng B đợt 2 tháng 1"></label>
        <label>Hạng thi <select name="license_class_code" required><option value="">Chọn hạng</option>@foreach($classes as $class)<option value="{{ $class }}" @selected(old('license_class_code') === $class)>Hạng {{ $class }}</option>@endforeach</select></label>
        <label>Ngày thi <input type="date" name="date" value="{{ old('date') }}" min="{{ today()->toDateString() }}" required></label>
        <label>Giờ thi <input type="time" name="time" value="{{ old('time', '07:30') }}" required></label>
        <label class="full">Địa điểm <input name="location" value="{{ old('location') }}" maxlength="200" required></label>
    </div></div>
    <div class="form-foot"><button class="btn" type="submit">Gửi AMI duyệt</button></div>
</form>
@endsection
