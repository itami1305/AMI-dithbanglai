@extends('admin.layout')
@section('title', 'Sửa gói học')
@section('content')
@php
    $groups = old('benefit_groups', collect($package->benefit_groups ?? [])->map(fn (array $group) => [
        'label' => $group['label'] ?? '',
        'items' => implode("\n", $group['items'] ?? []),
    ])->all());
    $groups = $groups === [] ? [['label' => '', 'items' => '']] : array_values($groups);
@endphp
<div class="top"><h1>Sửa gói học</h1></div>
<p><a href="{{ route('admin.content.index', 'courses') }}">← Quay lại khóa học</a></p>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><h2>{{ $package->name }} · {{ $course->name }}</h2>
<form class="admin-form" method="post" action="{{ route('admin.content.courses.packages.update', [$course, $package]) }}">
    @csrf @method('PUT')
    <label>Giá (₫) <input type="number" name="amount" min="0" max="4294967295" step="1" value="{{ old('amount', $package->amount) }}" required></label>
    <label>Mô tả <textarea name="description" required>{{ old('description', $package->description) }}</textarea></label>
    <div class="benefit-groups" data-benefit-groups data-max="{{ \App\Http\Controllers\Admin\ContentController::MAX_BENEFIT_GROUPS }}">
        <div class="benefit-groups__head">
            <h3>Quyền lợi</h3>
            <p class="muted">Mỗi nhóm có một tiêu đề và danh sách quyền lợi, mỗi dòng là một quyền lợi.</p>
        </div>
        <div class="benefit-groups__list" data-benefit-list>
            @foreach($groups as $index => $group)
                @include('admin.partials.benefit-group', ['index' => $index, 'group' => $group])
            @endforeach
        </div>
        <template data-benefit-template>
            @include('admin.partials.benefit-group', ['index' => '__INDEX__', 'group' => ['label' => '', 'items' => '']])
        </template>
        <button class="btn gh sm" type="button" data-benefit-add>+ Thêm nhóm quyền lợi</button>
    </div>
    <button class="btn" type="submit">Lưu thay đổi</button>
</form></div>
@endsection
