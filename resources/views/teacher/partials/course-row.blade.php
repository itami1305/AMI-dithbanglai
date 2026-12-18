{{-- Một dòng trong bảng khóa: $course kèm enrollments_count, groups_count. --}}
<tr>
    <td><strong>{{ $course->code }}</strong><div>{{ $course->name }}</div><div class="muted">{{ $course->program?->label() ?? $course->license_class_code }}</div>@unless($course->program)<span class="tag t-w">Chưa chọn hạng đào tạo</span>@endunless</td>
    <td>{{ $course->starts_on->format('d/m/Y') }}{{ $course->ends_on ? ' - '.$course->ends_on->format('d/m/Y') : '' }}<div class="muted">{{ $course->status->label() }}</div></td>
    <td>{{ $course->enrollments_count }} đã ghi danh<div class="muted">Đăng ký {{ (int) $course->class_theory_students + (int) $course->remote_theory_students }}</div><span class="tag {{ $course->is_open ? 't-ok' : 't-n' }}">{{ $course->is_open ? 'Đang nhận' : 'Đã đóng' }}</span></td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.courses.edit', $course->id) }}" aria-label="Sửa khóa {{ $course->code }}">Sửa</a>
        <a class="btn gh sm" data-modal-url href="{{ route('teacher.groups.index', $course->id) }}" aria-label="Lớp của khóa {{ $course->code }}">{{ $course->groups_count > 0 ? $course->groups_count.' lớp' : 'Chia lớp' }}</a></td>
</tr>
