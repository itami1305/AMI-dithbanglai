<?php

namespace App\Http\Controllers\Admin\App;

use App\Enums\TrainingProgram;
use App\Models\Enrollment;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentPayment;
use App\Services\App\AppNotifier;
use App\Services\App\EnrollmentCourses;
use App\Services\App\SchoolStudents;
use App\Services\App\StudentTuition;
use App\Services\App\TrainingVolume;
use App\Support\SystemLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Dữ liệu app của một học viên: tài khoản, ghi danh, giấy tờ, học phí. */
class StudentAppController extends AppAdminController
{
    public function show(Student $student, TrainingVolume $volume, EnrollmentCourses $courses): View
    {
        return $this->tryAction('mở dữ liệu app của học viên', fn () => view('admin.app.student', [
            'student' => $student->load(['account', 'enrollment.ruleSet', 'enrollment.trainingCourse', 'documents', 'charges', 'installments', 'payments']),
            'volume' => $volume->evaluate($student),
            'classes' => LicenseClass::query()->orderBy('sort_order')->get(['code', 'name']),
        ] + $courses->options($student->enrollment)));
    }

    public function updateProfile(Request $request, Student $student): RedirectResponse
    {
        return $this->tryAction('lưu thông tin học viên', function () use ($request, $student) {
            $student->update($request->validate([
                'name' => ['required', 'string', 'max:100'],
                'birth_date' => ['nullable', 'date', 'before:today'],
                'id_number' => ['nullable', 'regex:/^(\d{9}|\d{12})$/'],
            ], ['id_number.regex' => 'Số CCCD/CMND phải có 12 hoặc 9 chữ số.', 'birth_date.before' => 'Ngày sinh không hợp lệ.', 'name.required' => 'Cần nhập họ tên.']));

            return $this->back($request, $student, 'Đã lưu thông tin học viên.');
        });
    }

    public function saveAccount(Request $request, Student $student): RedirectResponse
    {
        return $this->tryAction('lưu tài khoản app', fn () => $this->back($request, $student, $this->saveAppAccount($request, $student)));
    }

    public function toggleAccount(Request $request, Student $student): RedirectResponse
    {
        return $this->tryAction('khóa/mở tài khoản app', fn () => $this->back($request, $student, $this->toggleAppAccount($student)));
    }

    public function saveEnrollment(Request $request, Student $student, EnrollmentCourses $courses, SchoolStudents $students): RedirectResponse
    {
        return $this->tryAction('lưu ghi danh', function () use ($request, $student, $courses, $students) {
            $input = $request->validate([
                'exam_school_id' => ['required', 'integer', 'exists:exam_schools,id'],
                'license_class_code' => ['required', 'exists:license_classes,code'],
                'training_course_id' => ['nullable', 'integer'],
                'program' => ['nullable', Rule::enum(TrainingProgram::class)],
                'status' => ['required', Rule::in(array_keys(Enrollment::STATUSES))],
                'session_quota' => ['nullable', 'integer', 'min:1', 'max:500'],
                'completed_at' => ['nullable', 'date'],
            ], ['exam_school_id.required' => 'Cần chọn trường.', 'license_class_code.required' => 'Cần chọn hạng.'], [
                'session_quota' => 'số buổi', 'program' => 'chương trình đào tạo',
            ]);
            $students->announce($student->enrollment()->updateOrCreate([], $courses->resolve($input, $student->enrollment)));

            return $this->back($request, $student, 'Đã lưu ghi danh.');
        });
    }

    /** Chỉ tiêu của trường (không thấp hơn luật) và số liệu chính thức sau khi đối chiếu. */
    public function saveVolume(Request $request, Student $student): RedirectResponse
    {
        return $this->tryAction('lưu khối lượng đào tạo', function () use ($request, $student) {
            $enrollment = $student->enrollment()->whereNotNull('training_rule_set_id')->firstOrFail();
            $rules = ['target' => ['array'], 'official' => ['array'], 'official_checked_on' => ['nullable', 'date', 'before_or_equal:today'], 'official_source' => ['nullable', 'string', 'max:150']];
            $names = ['official_checked_on' => 'ngày đối chiếu', 'official_source' => 'nguồn số liệu'];
            foreach ($enrollment->requirements as $row) {
                $rules["target.{$row['key']}"] = $row['law'] === null ? ['exclude'] : ['required', 'numeric', 'min:'.$row['law'], 'max:10000'];
                $rules["official.{$row['key']}"] = ['nullable', 'numeric', 'min:0', 'max:10000'];
                $names["target.{$row['key']}"] = 'chỉ tiêu '.mb_strtolower($row['label']);
                $names["official.{$row['key']}"] = 'số chính thức '.mb_strtolower($row['label']);
            }
            if (array_filter((array) $request->input('official'), 'filled') !== []) {
                array_unshift($rules['official_checked_on'], 'required');
                array_unshift($rules['official_source'], 'required');
            }
            $input = $request->validate($rules, [
                'target.*.min' => ':Attribute không được thấp hơn mức luật (:min).', 'required' => 'Cần nhập :attribute.',
                'numeric' => ':Attribute phải là số.', 'official_checked_on.before_or_equal' => 'Ngày đối chiếu không được sau hôm nay.',
            ], $names);
            $enrollment->update([
                'requirements' => array_map(fn (array $row): array => $row['law'] === null ? $row : ['target' => $input['target'][$row['key']] + 0] + $row, $enrollment->requirements),
                'official' => array_map(fn (mixed $value): int|float => $value + 0, array_filter(($input['official'] ?? []) + ($enrollment->official ?? []), 'filled')),
                'official_checked_on' => $input['official_checked_on'] ?? null,
                'official_source' => $input['official_source'] ?? null,
            ]);

            return $this->back($request, $student, 'Đã lưu khối lượng đào tạo.');
        });
    }

    public function createTuition(Request $request, Student $student, StudentTuition $tuition): View|RedirectResponse
    {
        return $this->tryAction('mở form lập học phí', fn () => $tuition->canCreate($student)
            ? view('admin.app.tuition', ['student' => $student->loadSum('payments as paid', 'amount')] + $tuition->options($student->lead))
            : $this->back($request, $student, 'Học viên đã có khoản phải đóng hoặc lịch đóng.'));
    }

    public function storeTuition(Request $request, Student $student, StudentTuition $tuition): RedirectResponse
    {
        return $this->tryAction('lập học phí', function () use ($request, $student, $tuition) {
            $tuition->create($student, $tuition->resolve(['tuition_mode' => StudentTuition::NOW] + $request->all()));

            return $this->back($request, $student, 'Đã lập học phí.');
        });
    }

    public function storeMoney(Request $request, Student $student, string $kind): RedirectResponse
    {
        return $this->tryAction('lưu học phí', function () use ($request, $student, $kind) {
            $messages = ['required' => 'Cần nhập đủ :attribute.', 'amount.not_in' => 'Số tiền phải khác 0.', 'integer' => ':Attribute phải là số nguyên.', 'min' => ':Attribute quá nhỏ.'];
            $names = ['name' => 'nội dung', 'amount' => 'số tiền', 'due_date' => 'hạn đóng', 'paid_at' => 'ngày thu', 'method' => 'hình thức', 'note' => 'ghi chú'];
            $money = ['required', 'integer', 'min:1', 'max:1000000000'];
            $input = $request->validate(match ($kind) {
                'charges' => ['name' => ['required', 'string', 'max:150'], 'amount' => ['required', 'integer', 'between:-1000000000,1000000000', 'not_in:0']],
                'installments' => ['name' => ['required', 'string', 'max:150'], 'amount' => $money, 'due_date' => ['required', 'date']],
                'payments' => [
                    'amount' => $request->input('method') === 'adjustment' ? ['required', 'integer', 'between:-1000000000,1000000000', 'not_in:0'] : $money,
                    'paid_at' => ['required', 'date', 'before_or_equal:today'],
                    'method' => ['required', Rule::in(array_keys(StudentPayment::METHODS))],
                    'note' => ['nullable', 'required_if:method,adjustment', 'string', 'max:255'],
                ],
            }, $messages, $names);
            $student->{$kind}()->create($input);

            return $this->back($request, $student, 'Đã lưu học phí.');
        });
    }

    public function destroyMoney(Request $request, Student $student, string $kind, int $id): RedirectResponse
    {
        return $this->tryAction('xóa khoản học phí', function () use ($request, $student, $kind, $id) {
            $student->{$kind}()->findOrFail($id)->delete();

            return $this->back($request, $student, 'Đã xóa.');
        });
    }

    public function document(Student $student, int $document): BinaryFileResponse
    {
        return $this->tryAction('mở giấy tờ', function () use ($student, $document) {
            $model = $student->documents()->findOrFail($document);
            $disk = Storage::disk(StudentDocument::DISK);
            abort_unless($disk->exists($model->file), 404, 'Tệp không còn trên máy chủ.');
            SystemLog::audit('document.viewed', ['student_id' => $student->id, 'type' => $model->type]);

            return response()->file($disk->path($model->file), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        });
    }

    public function reviewDocument(Request $request, Student $student, int $document, AppNotifier $notifier): RedirectResponse
    {
        return $this->tryAction('duyệt giấy tờ', function () use ($request, $student, $document, $notifier) {
            $input = $request->validate([
                'status' => ['required', Rule::in(['approved', 'rejected'])],
                'expires_at' => ['nullable', 'date'],
                'review_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
            ], ['review_note.required_if' => 'Cần ghi lý do khi yêu cầu nộp lại.']);
            $model = $student->documents()->findOrFail($document);
            $model->update($input + ['review_note' => null]);
            $label = StudentDocument::TYPES[$model->type];
            $notifier->send($student, $model->status === 'approved' ? 'Giấy tờ đã được xác nhận' : 'Cần nộp lại giấy tờ', $label.($model->review_note ? ': '.$model->review_note : '.'), 'profile');

            return $this->back($request, $student, "Đã cập nhật {$label}.");
        });
    }

    private function back(Request $request, Student $student, string $status): RedirectResponse
    {
        return $this->done($request, 'admin.students.app.show', ['student' => $student], $status);
    }
}
