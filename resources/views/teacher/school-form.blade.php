@extends('teacher.layout')
@section('title', 'Sửa thông tin trường')
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Thông tin trường', 'heading' => $school->name, 'back' => 'teacher.school'])
<form class="admin-form school-form" method="post" action="{{ route('teacher.school.update') }}">@include('admin.partials.modal-field') @method('PUT')
    <div class="card"><fieldset><legend>Liên hệ</legend><div class="form-grid">
        <label>Số điện thoại <input type="tel" name="phone" value="{{ old('phone', $school->phone) }}" maxlength="30"><small class="muted">Đổi số ở đây không đổi số đăng nhập</small></label>
        <label>Email <input type="email" name="email" value="{{ old('email', $school->email) }}" maxlength="150"></label>
        <label>Website <input type="url" name="website" value="{{ old('website', $school->website) }}" maxlength="200" placeholder="https://"></label>
        <label>Người đại diện <input name="representative" value="{{ old('representative', $school->representative) }}" maxlength="100"></label>
        @include('admin.partials.address-fields', ['record' => $school, 'required' => true, 'wardUrl' => route('address.wards')])
    </div></fieldset></div>
    <div class="card"><fieldset><legend>Cơ sở vật chất</legend><div class="form-grid">
        @foreach(['yard_area' => ['Diện tích sân tập (m²)', 10000000], 'practice_vehicle_count' => ['Số xe tập lái', 65535], 'simulator_count' => ['Số cabin học lái', 65535], 'theory_teacher_count' => ['Số giáo viên lý thuyết', 65535], 'practice_teacher_count' => ['Số giáo viên thực hành', 65535]] as $field => [$label, $max])<label>{{ $label }} <input type="number" name="{{ $field }}" value="{{ old($field, $school->{$field}) }}" min="0" max="{{ $max }}"></label>@endforeach
        <div class="full"><input type="hidden" name="has_dat" value="0"><label class="app-check"><input type="checkbox" name="has_dat" value="1" @checked(old('has_dat', $school->has_dat))> Xe có thiết bị giám sát hành trình (DAT)</label></div>
    </div></fieldset></div>
    <div class="form-foot"><button class="btn" type="submit">Lưu thông tin</button></div>
</form>
@endsection
