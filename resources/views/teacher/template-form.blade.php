@extends('teacher.layout')
@section('title', 'Ca mẫu')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Ca mẫu hằng tuần', 'heading' => $template->exists ? \App\Models\SessionTemplate::WEEKDAYS[$template->weekday].', '.$template->start : 'Thêm ca mẫu', 'back' => 'teacher.templates.index'])
<form class="admin-form school-form" method="post" action="{{ $template->exists ? route('teacher.templates.update', $template->id) : route('teacher.templates.store') }}">@include('admin.partials.modal-field') @if($template->exists)@method('PUT')@endif
    <div class="card"><div class="form-grid">
        <label>Thứ <select name="weekday" required>@foreach(\App\Models\SessionTemplate::WEEKDAYS as $value => $label)<option value="{{ $value }}" @selected((int) old('weekday', $template->weekday) === $value)>{{ $label }}</option>@endforeach</select></label>
        @include('teacher.partials.session-fields', ['slot' => ['type' => $template->type->value, 'start' => $template->start ?? '08:00', 'end' => $template->end ?? '10:00'] + $template->only(['content', 'location', 'capacity', 'cancel_hours', 'training_vehicle_id'])])
    </div></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $template->exists ? 'Lưu ca mẫu' : 'Thêm ca mẫu' }}</button></div>
</form>
@endsection
