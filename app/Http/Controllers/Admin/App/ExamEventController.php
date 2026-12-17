<?php

namespace App\Http\Controllers\Admin\App;

use App\Enums\ExamEventStatus;
use App\Models\ExamEvent;
use App\Models\ExamRegistration;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Services\App\AppNotifier;
use App\Services\App\ExamRegistrar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Kỳ thi của học viên AMI trên app: tạo, duyệt, xếp học viên, nhập kết quả. */
class ExamEventController extends AppAdminController
{
    public function __construct(private ExamRegistrar $registrar, private AppNotifier $notifier) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải kỳ thi', function () use ($request) {
            $status = ExamEventStatus::tryFrom((string) $request->query('status', ''));

            return view('admin.app.exams', [
                'status' => $status,
                'counts' => ExamEvent::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'exams' => ExamEvent::query()->with(['school:id,name', 'creator:id,name'])->withCount('registrations')
                    ->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->orderByDesc('starts_at')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form kỳ thi', fn () => $this->form(new ExamEvent(['status' => ExamEventStatus::Approved])));
    }

    public function edit(ExamEvent $exam): View
    {
        return $this->tryAction('mở kỳ thi', fn () => $this->form($exam));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryAction('tạo kỳ thi', function () use ($request) {
            $exam = ExamEvent::create($this->data($request));

            return $this->back($request, $exam, 'Đã tạo kỳ thi. Hãy xếp học viên bên dưới.');
        });
    }

    public function update(Request $request, ExamEvent $exam): RedirectResponse
    {
        return $this->tryAction('lưu kỳ thi', function () use ($request, $exam) {
            $data = $this->data($request, $exam);
            DB::transaction(function () use ($exam, $data): void {
                $before = $exam->status;
                $moved = ! $exam->starts_at->equalTo($data['starts_at']) || $exam->location !== $data['location'];
                $exam->update($data);
                foreach ($exam->registrations()->with('student.account')->get() as $registration) {
                    if ($exam->status === ExamEventStatus::Approved && $before !== ExamEventStatus::Approved) {
                        $this->registrar->announce($exam, $registration->student);
                    } elseif ($exam->status === ExamEventStatus::Approved && $moved) {
                        $registration->update(['last_reminder_days' => null]);
                        $this->notifier->send($registration->student, 'Lịch thi thay đổi', "{$exam->name}: {$exam->starts_at->format('H:i, d/m/Y')} tại {$exam->location}.", 'exams');
                    } elseif ($exam->status === ExamEventStatus::Cancelled && $before === ExamEventStatus::Approved) {
                        $this->notifier->send($registration->student, 'Kỳ thi bị hủy', $exam->name.($exam->status_note ? ': '.$exam->status_note : '.'), 'exams');
                    }
                }
            });

            return $this->back($request, $exam, 'Đã lưu kỳ thi.');
        });
    }

    public function addStudent(Request $request, ExamEvent $exam): RedirectResponse
    {
        return $this->tryApp('xếp học viên vào kỳ thi', function () use ($request, $exam) {
            $input = $request->validate(['student_id' => ['required', 'integer', 'exists:students,id'], 'override_reason' => ['nullable', 'string', 'max:255']], ['student_id.required' => 'Cần chọn học viên.']);
            $student = Student::query()->findOrFail($input['student_id']);
            $warnings = collect($this->registrar->issues($exam, $student))->where('blocking', false)->pluck('message');
            $this->registrar->register($exam, $student, $input['override_reason'] ?? null);

            return $this->back($request, $exam, "Đã xếp {$student->name}.".($warnings->isEmpty() ? '' : ' Lưu ý: '.$warnings->implode('; ').'.'));
        });
    }

    public function removeStudent(Request $request, ExamEvent $exam, int $registration): RedirectResponse
    {
        return $this->tryAction('bỏ học viên khỏi kỳ thi', function () use ($request, $exam, $registration) {
            $exam->registrations()->findOrFail($registration)->delete();

            return $this->back($request, $exam, 'Đã bỏ học viên khỏi kỳ thi.');
        });
    }

    public function results(Request $request, ExamEvent $exam): RedirectResponse
    {
        return $this->tryAction('lưu kết quả thi', function () use ($request, $exam) {
            $input = $request->validate([
                'results' => ['required', 'array'],
                'results.*' => ['array:'.implode(',', array_keys(ExamRegistration::PARTS))],
                'results.*.*' => ['nullable', Rule::in(array_keys(ExamRegistration::RESULTS))],
            ], ['results.required' => 'Kỳ thi chưa có học viên.']);

            DB::transaction(function () use ($exam, $input): void {
                foreach ($exam->registrations()->with('student.account')->get() as $registration) {
                    $results = array_filter($input['results'][$registration->id] ?? []);
                    if ($results == ($registration->results ?? [])) {
                        continue;
                    }
                    $registration->update(['results' => $results]);
                    $this->notifier->send($registration->student, 'Đã có kết quả thi', $exam->name.'. Mở Lịch thi để xem.', 'exams');
                }
            });

            return $this->back($request, $exam, 'Đã lưu kết quả.');
        });
    }

    private function form(ExamEvent $exam): View
    {
        $exam->loadMissing(['registrations.student.enrollment', 'creator']);

        return view('admin.app.exam-form', [
            'exam' => $exam,
            'schools' => ExamSchool::query()->orderBy('name')->get(['id', 'name']),
            'classes' => LicenseClass::query()->orderBy('sort_order')->get(['code', 'name']),
            'candidates' => $exam->exists ? Student::query()
                ->whereHas('enrollment', fn (Builder $query) => $query->where('exam_school_id', $exam->exam_school_id)->where('license_class_code', $exam->license_class_code)->whereIn('status', ['studying', 'completed']))
                ->whereNotIn('id', $exam->registrations->pluck('student_id'))->orderBy('name')->get(['id', 'name', 'phone']) : collect(),
        ]);
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?ExamEvent $exam = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            // Đã xếp học viên thì giữ nguyên trường và hạng để điều kiện xếp thi còn đúng.
            'exam_school_id' => ['required', 'integer', $exam?->registrations()->exists() ? Rule::in([$exam->exam_school_id]) : 'exists:exam_schools,id'],
            'license_class_code' => ['required', $exam?->registrations()->exists() ? Rule::in([$exam->license_class_code]) : 'exists:license_classes,code'],
            'starts_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:200'],
            'status' => ['required', Rule::enum(ExamEventStatus::class)],
            'status_note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Cần nhập tên kỳ thi.', 'exam_school_id.required' => 'Cần chọn trường.', 'exam_school_id.in' => 'Kỳ thi đã có học viên, không đổi được trường.',
            'license_class_code.in' => 'Kỳ thi đã có học viên, không đổi được hạng.', 'starts_at.required' => 'Cần nhập thời gian thi.', 'location.required' => 'Cần nhập địa điểm.',
        ]);
    }

    private function back(Request $request, ExamEvent $exam, string $status): RedirectResponse
    {
        return $this->done($request, 'admin.app-exams.edit', ['exam' => $exam], $status);
    }
}
