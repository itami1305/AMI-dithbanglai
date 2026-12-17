@extends('admin.layout')
@section('title', $school->exists ? 'Sửa trường' : 'Thêm trường')
@section('content')
@php($modal = request()->boolean('modal'))
@php($type = \App\Enums\SchoolType::tryFrom((string) old('type', $school->type?->value)) ?? \App\Enums\SchoolType::Training)
@php($selectedClasses = array_map('strval', old('license_classes', $school->exists ? $school->licenseClasses->pluck('id')->all() : [])))
@php($date = fn (string $field) => old($field, $school->$field?->format('Y-m-d')))
<div class="top"><div><div class="eyebrow">Trường thi</div><h1>{{ $school->exists ? $school->name : 'Thêm trường mới' }}</h1></div></div>
@unless($modal)<p><a href="{{ route('admin.schools.index') }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($school->exists)
    @php($issues = $school->eligibilityIssues())
    @if($issues === [])
        <div class="notice" role="status">Đủ điều kiện {{ $school->type === \App\Enums\SchoolType::Both ? 'đào tạo và sát hạch' : ($school->type->trains() ? 'đào tạo lái xe' : 'tổ chức sát hạch') }} theo dữ liệu đã nhập.@foreach($school->expiryWarnings() as $warning) {{ $warning }}.@endforeach</div>
    @else
        <div class="warn-box" role="status"><strong>Chưa đủ điều kiện:</strong> {{ implode('; ', $issues) }}.</div>
    @endif
@endif
@if($school->exists)<div class="card"><h2>Tài khoản điều hành</h2>
    @if($manager)<p>{{ $manager->name }} · đăng nhập app bằng số <strong>{{ $manager->account?->phone ?? $manager->phone }}</strong>. <a href="{{ route('admin.teachers.edit', ['teacher' => $manager] + ($modal ? ['modal' => 1] : [])) }}">Đổi số, đặt lại mật khẩu</a></p>
    @else<p class="muted">Trường chưa có tài khoản điều hành. Tài khoản được tạo khi lưu, nếu trường đang hoạt động và có số điện thoại chưa dùng cho giáo viên khác.</p>@endif
</div>@endif
<div class="card"><form class="admin-form school-form" method="post" enctype="multipart/form-data" action="{{ $school->exists ? route('admin.schools.update', $school) : route('admin.schools.store') }}">
    @include('admin.partials.modal-field') @if($school->exists)@method('PUT')@endif

    <fieldset><legend>Thông tin chung</legend><div class="form-grid">
        <label class="full">Tên trường <input name="name" value="{{ old('name', $school->name) }}" maxlength="200" required>@if($school->exists)<small class="muted">Mã trường: {{ $school->code }}</small>@else<small class="muted">Mã trường được tạo tự động khi lưu</small>@endif</label>
        <label>Loại cơ sở
            <select name="type" required data-school-type>
                @foreach($types as $case)<option value="{{ $case->value }}" @selected($type === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </label>
        <label>Trạng thái hoạt động
            <select name="status" required>
                @foreach($statuses as $case)<option value="{{ $case->value }}" @selected(old('status', $school->status?->value) === $case->value)>{{ $case->label() }}</option>@endforeach
            </select>
        </label>
        @include('admin.partials.address-fields', ['record' => $school->exists ? $school : null, 'required' => true])
        <label>Số điện thoại <input type="tel" name="phone" value="{{ old('phone', $school->phone) }}" maxlength="30">@unless($manager)<small class="muted">Dùng làm số đăng nhập của tài khoản điều hành. Mật khẩu ngẫu nhiên hiện một lần sau khi lưu.</small>@endunless</label>
        <label>Email <input type="email" name="email" value="{{ old('email', $school->email) }}" maxlength="150"></label>
        <label class="full">Website <input type="url" name="website" value="{{ old('website', $school->website) }}" maxlength="200" placeholder="https://"></label>
    </div></fieldset>

    <fieldset><legend>Pháp nhân</legend><div class="form-grid">
        <label class="full">Tên pháp nhân <input name="legal_name" value="{{ old('legal_name', $school->legal_name) }}" maxlength="200" placeholder="Công ty CP / Trường Trung cấp..."></label>
        <label>Mã số thuế <input name="tax_code" value="{{ old('tax_code', $school->tax_code) }}" maxlength="14" inputmode="numeric" pattern="\d{10}(-\d{3})?" placeholder="0101234567"></label>
        <label>Người đại diện <input name="representative" value="{{ old('representative', $school->representative) }}" maxlength="100"></label>
        <label class="full">Mã cơ sở trên hệ thống quản lý đào tạo <input name="registry_code" value="{{ old('registry_code', $school->registry_code) }}" maxlength="50" placeholder="5 chữ số do Sở Xây dựng cấp, ví dụ 01003"></label>
    </div></fieldset>

    <fieldset data-school-section="training" @if(! $type->trains()) hidden @endif><legend>Giấy phép đào tạo lái xe</legend><div class="form-grid">
        <label>Số giấy phép <input name="training_license_no" value="{{ old('training_license_no', $school->training_license_no) }}" maxlength="100"></label>
        <label>Cơ quan cấp <input name="training_license_issuer" value="{{ old('training_license_issuer', $school->training_license_issuer) }}" maxlength="150" placeholder="Sở Xây dựng ..."></label>
        <label>Ngày cấp <input type="date" name="training_license_issued_at" value="{{ $date('training_license_issued_at') }}"></label>
        <label>Ngày hết hạn <input type="date" name="training_license_expires_at" value="{{ $date('training_license_expires_at') }}"><small class="muted">Để trống nếu giấy phép không ghi thời hạn</small></label>
        <label class="full">Hạng được đào tạo
            <select name="license_classes[]" multiple data-multiselect-filter="Tìm hạng bằng">
                @foreach($licenseClasses as $class)<option value="{{ $class->id }}" @selected(in_array((string) $class->id, $selectedClasses, true))>{{ $class->code }} — {{ $class->name }}</option>@endforeach
            </select>
        </label>
        <label>Lưu lượng đào tạo (học viên) <input type="number" name="training_capacity" value="{{ old('training_capacity', $school->training_capacity) }}" min="0" max="100000"></label>
        @include('admin.partials.upload-file', ['name' => 'training_license_file', 'label' => 'Bản scan giấy phép đào tạo', 'current' => $school->training_license_file, 'url' => $school->exists ? route('admin.schools.file', [$school, 'training_license_file']) : null])
    </div></fieldset>

    <fieldset data-school-section="exam" @if(! $type->examines()) hidden @endif><legend>Trung tâm sát hạch</legend><div class="form-grid">
        <label>Số giấy chứng nhận <input name="exam_center_cert_no" value="{{ old('exam_center_cert_no', $school->exam_center_cert_no) }}" maxlength="100"></label>
        <label>Loại trung tâm
            <select name="exam_center_grade">
                <option value="">Chưa chọn</option>
                @foreach([1, 2, 3] as $grade)<option value="{{ $grade }}" @selected((string) old('exam_center_grade', $school->exam_center_grade) === (string) $grade)>Loại {{ $grade }}</option>@endforeach
            </select>
        </label>
        <label>Ngày cấp <input type="date" name="exam_center_cert_issued_at" value="{{ $date('exam_center_cert_issued_at') }}"></label>
        <label>Ngày hết hạn <input type="date" name="exam_center_cert_expires_at" value="{{ $date('exam_center_cert_expires_at') }}"></label>
        @include('admin.partials.upload-file', ['name' => 'exam_center_cert_file', 'label' => 'Bản scan giấy chứng nhận sát hạch', 'current' => $school->exam_center_cert_file, 'url' => $school->exists ? route('admin.schools.file', [$school, 'exam_center_cert_file']) : null])
    </div></fieldset>

    <fieldset><legend>Cơ sở vật chất</legend><div class="form-grid">
        <label>Diện tích sân tập lái (m²) <input type="number" name="yard_area" value="{{ old('yard_area', $school->yard_area) }}" min="0"></label>
        <label>Sân tập
            <select name="yard_ownership">
                <option value="">Chưa chọn</option>
                <option value="owned" @selected(old('yard_ownership', $school->yard_ownership) === 'owned')>Sở hữu</option>
                <option value="leased" @selected(old('yard_ownership', $school->yard_ownership) === 'leased')>Thuê</option>
            </select>
        </label>
        <label>Số xe tập lái <input type="number" name="practice_vehicle_count" value="{{ old('practice_vehicle_count', $school->practice_vehicle_count) }}" min="0" max="65535"></label>
        <label>Số cabin học lái <input type="number" name="simulator_count" value="{{ old('simulator_count', $school->simulator_count) }}" min="0" max="65535"></label>
        <label>Giáo viên lý thuyết <input type="number" name="theory_teacher_count" value="{{ old('theory_teacher_count', $school->theory_teacher_count) }}" min="0" max="65535"></label>
        <label>Giáo viên thực hành <input type="number" name="practice_teacher_count" value="{{ old('practice_teacher_count', $school->practice_teacher_count) }}" min="0" max="65535"></label>
        <label class="full"><input type="checkbox" name="has_dat" value="1" @checked(old('has_dat', $school->has_dat))> Có thiết bị DAT giám sát thời gian và quãng đường học thực hành</label>
    </div></fieldset>

    <fieldset><legend>Xác minh</legend><div class="form-grid">
        <label class="full"><input type="checkbox" name="verified" value="1" @checked(old('verified', $school->verified_at !== null))> Đã đối chiếu với giấy tờ gốc
            @if($school->verified_at)<small class="muted">({{ $school->verified_at->format('d/m/Y H:i') }}@if($school->verifier) · {{ $school->verifier->name }}@endif)</small>@endif
        </label>
        <label class="full">Ghi chú <textarea name="notes" rows="3" maxlength="2000">{{ old('notes', $school->notes) }}</textarea></label>
    </div></fieldset>

    <div><button class="btn" type="submit">{{ $school->exists ? 'Lưu thay đổi' : 'Thêm trường' }}</button></div>
</form></div>
@endsection
