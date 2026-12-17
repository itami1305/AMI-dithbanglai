{{-- Chọn khóa và chương trình đào tạo theo trường, hạng trong cùng form (lọc ở admin-demo.js). Cần $courses; tùy chọn $selectedCourse, $selectedProgram. --}}
<label>Khóa của trường
    <select name="training_course_id" data-course-filter>
        <option value="">Chưa xếp khóa</option>
        @foreach($courses as $course)<option value="{{ $course->id }}" data-school="{{ $course->exam_school_id }}" data-class="{{ $course->license_class_code }}" data-program="{{ $course->program?->value }}" @selected((string) old('training_course_id', $selectedCourse ?? null) === (string) $course->id)>{{ $course->code }}{{ $course->program ? ' · '.$course->program->label() : '' }} · khai giảng {{ $course->starts_on->format('d/m/Y') }}{{ $course->is_open ? '' : ' (đã đóng)' }}</option>@endforeach
    </select>
    <small class="muted" data-course-hint>Khóa do giáo viên điều hành của trường tạo trên app.</small>
</label>
<label>Chương trình đào tạo
    <select name="program" data-program-filter>
        <option value="">Chưa chốt</option>
        @foreach(\App\Enums\TrainingProgram::cases() as $program)<option value="{{ $program->value }}" data-class="{{ $program->licenseClass() }}" @selected(old('program', $selectedProgram ?? null) === $program->value)>{{ $program->label() }}</option>@endforeach
    </select>
    <small class="muted">Đã chọn khóa thì lấy theo khóa. Định mức được chụp vào hồ sơ theo ngày khai giảng.</small>
</label>
