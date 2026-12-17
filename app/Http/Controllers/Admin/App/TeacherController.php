<?php

namespace App\Http\Controllers\Admin\App;

use App\Enums\TeacherStatus;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\LicenseClass;
use App\Models\Teacher;
use App\Services\App\TeacherApproval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách giáo viên', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $status = TeacherStatus::tryFrom((string) $request->query('status', ''));

            return view('admin.app.teachers', [
                'term' => $term,
                'status' => $status,
                'counts' => Teacher::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'teachers' => Teacher::query()->with(['school:id,name', 'account'])->withCount('sessions')
                    ->withAvg(['reviews' => fn (Builder $query) => $query->where('is_excluded', false)], 'stars')
                    ->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                    ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest()->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form thêm giáo viên', fn () => $this->form(new Teacher(['license_classes' => []])));
    }

    public function edit(Teacher $teacher): View
    {
        return $this->tryAction('mở hồ sơ giáo viên', fn () => $this->form($teacher));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryAction('thêm giáo viên', function () use ($request) {
            // Admin tự nhập thì coi như đã xác minh.
            $teacher = Teacher::create($this->data($request) + ['status' => TeacherStatus::Approved, 'approved_at' => now(), 'approved_by_admin_id' => auth('admin')->id()]);

            return $this->back($request, $teacher, 'Đã thêm giáo viên. Hãy đặt mật khẩu app để giáo viên đăng nhập.');
        });
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        return $this->tryAction('lưu giáo viên', function () use ($request, $teacher) {
            $data = $this->data($request, $teacher);
            try {
                DB::transaction(function () use ($teacher, $data): void {
                    $teacher->update($data);
                    $teacher->account?->update(['phone' => $teacher->phone]);
                });
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['phone' => 'Số điện thoại đã được dùng cho giáo viên khác.']);
            }

            return $this->back($request, $teacher, 'Đã lưu giáo viên.');
        });
    }

    public function status(Request $request, Teacher $teacher, TeacherApproval $approval): RedirectResponse
    {
        return $this->tryAction('duyệt giáo viên', function () use ($request, $teacher, $approval) {
            $input = $request->validate([
                'status' => ['required', Rule::in([TeacherStatus::Approved->value, TeacherStatus::Rejected->value])],
                'status_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
            ], ['status_note.required_if' => 'Cần ghi lý do khi từ chối.']);
            $approved = $input['status'] === TeacherStatus::Approved->value;
            $approval->decide($teacher, $request->user('admin'), TeacherStatus::from($input['status']), $input['status_note'] ?? null);

            return $this->back($request, $teacher, $approved ? 'Đã duyệt giáo viên.' : 'Đã từ chối giáo viên.');
        });
    }

    public function saveAccount(Request $request, Teacher $teacher): RedirectResponse
    {
        return $this->tryAction('lưu tài khoản app', fn () => $this->back($request, $teacher, $this->saveAppAccount($request, $teacher)));
    }

    public function toggleAccount(Request $request, Teacher $teacher): RedirectResponse
    {
        return $this->tryAction('khóa/mở tài khoản app', fn () => $this->back($request, $teacher, $this->toggleAppAccount($teacher)));
    }

    private function form(Teacher $teacher): View
    {
        return view('admin.app.teacher-form', [
            'teacher' => $teacher->loadMissing('account'),
            'schools' => ExamSchool::query()->when($teacher->isManager(), fn (Builder $query) => $query->whereKey($teacher->exam_school_id))->orderBy('name')->get(['id', 'name']),
            'classes' => LicenseClass::query()->orderBy('sort_order')->get(['code', 'name']),
        ]);
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?Teacher $teacher = null): array
    {
        // Vai trò không sửa ở đây: form này thêm giáo viên dạy, tài khoản điều hành tạo theo trường và gắn cố định với trường đó.
        $manager = $teacher?->isManager() ?? false;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'exam_school_id' => ['required', 'integer', $manager ? Rule::in([$teacher->exam_school_id]) : 'exists:exam_schools,id'],
            'license_classes' => $manager ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'license_classes.*' => ['string', 'exists:license_classes,code'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            'training_ground' => ['nullable', 'string', 'max:150'],
        ], [
            'name.required' => 'Cần nhập họ tên.', 'phone.required' => 'Cần nhập số điện thoại.', 'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'exam_school_id.required' => 'Cần chọn trường.', 'exam_school_id.in' => 'Tài khoản điều hành gắn với trường, không chuyển sang trường khác được.', 'license_classes.required' => 'Cần chọn ít nhất một hạng được dạy.',
        ]);

        return ['phone' => Lead::normalizePhone($data['phone'])] + $data + ['license_classes' => []];
    }

    private function back(Request $request, Teacher $teacher, string $status): RedirectResponse
    {
        return $this->done($request, 'admin.teachers.edit', ['teacher' => $teacher], $status);
    }
}
