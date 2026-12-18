@extends('teacher.layout')
@section('title', $vehicle->exists ? 'Xe '.$vehicle->plate : 'Thêm xe')
@section('content')
@php($classes = array_unique([...$classes, ...array_filter([$vehicle->license_class_code])]))
@include('admin.app.partials.head', ['eyebrow' => 'Xe tập lái', 'heading' => $vehicle->exists ? $vehicle->plate : 'Thêm xe', 'back' => 'teacher.vehicles.index'])
@if($vehicle->exists && $vehicle->warnings() !== [])<div class="warn-box" role="note">{{ implode('. ', $vehicle->warnings()) }}. Giấy tờ hết hạn thì không gắn xe vào ca được.</div>@endif
<form class="admin-form school-form" method="post" action="{{ $vehicle->exists ? route('teacher.vehicles.update', $vehicle->id) : route('teacher.vehicles.store') }}">@include('admin.partials.modal-field') @if($vehicle->exists)@method('PUT')@endif
    <div class="card"><fieldset><legend>Xe</legend><div class="form-grid">
        <label>Biển số <input name="plate" value="{{ old('plate', $vehicle->plate) }}" maxlength="20" required></label>
        <label>Tên xe <input name="name" value="{{ old('name', $vehicle->name) }}" maxlength="100" placeholder="Ví dụ: Toyota Vios 2023"></label>
        <label>Hạng <select name="license_class_code" required><option value="">Chọn hạng</option>@foreach($classes as $class)<option value="{{ $class }}" @selected(old('license_class_code', $vehicle->license_class_code) === $class)>Hạng {{ $class }}</option>@endforeach</select></label>
        <label>Hộp số <select name="transmission" required>@foreach(\App\Models\TrainingVehicle::TRANSMISSIONS as $value => $label)<option value="{{ $value }}" @selected(old('transmission', $vehicle->transmission) === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>Giáo viên phụ trách <select name="teacher_id" data-select-filter="Tìm giáo viên"><option value="">Chưa giao</option>@foreach($teachers as $item)<option value="{{ $item->id }}" @selected((string) old('teacher_id', $vehicle->teacher_id) === (string) $item->id)>{{ $item->name }}</option>@endforeach</select></label>
        <label>Trạng thái <select name="status" required>@foreach(\App\Enums\VehicleStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('status', $vehicle->status->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select></label>
    </div></fieldset></div>
    <div class="card"><fieldset><legend>Giấy tờ</legend><div class="form-grid">
        <label>Số giấy phép xe tập lái <input name="permit_no" value="{{ old('permit_no', $vehicle->permit_no) }}" maxlength="50"></label>
        <label>Hạn giấy phép <input type="date" name="permit_expires_on" value="{{ old('permit_expires_on', $vehicle->permit_expires_on?->format('Y-m-d')) }}"></label>
        <label>Hạn đăng kiểm <input type="date" name="inspection_expires_on" value="{{ old('inspection_expires_on', $vehicle->inspection_expires_on?->format('Y-m-d')) }}"></label>
        <label class="full">Ghi chú <input name="note" value="{{ old('note', $vehicle->note) }}" maxlength="255"></label>
    </div></fieldset></div>
    <div class="form-foot"><button class="btn" type="submit">{{ $vehicle->exists ? 'Lưu xe' : 'Thêm xe' }}</button></div>
</form>
@endsection
