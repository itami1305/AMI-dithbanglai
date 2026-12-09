@extends('admin.layout')
@section('title', 'Sửa gói học')
@section('content')
<div class="top"><h1>Sửa gói học</h1></div>
<p><a href="{{ route('admin.content.index', 'courses') }}">← Quay lại khóa học</a></p>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><h2>{{ $package->name }} · {{ $course->name }}</h2>
<form class="admin-form" method="post" action="{{ route('admin.content.courses.packages.update', [$course, $package]) }}">
    @csrf @method('PUT')
    <label>Giá (₫) <input type="number" name="amount" min="0" max="4294967295" step="1" value="{{ old('amount', $package->amount) }}" required></label>
    <label>Mô tả <textarea name="description" required>{{ old('description', $package->description) }}</textarea></label>
    <button class="btn" type="submit">Lưu thay đổi</button>
</form></div>
@endsection
