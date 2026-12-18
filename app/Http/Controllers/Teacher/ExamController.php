<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\ExamEventStatus;
use App\Models\ExamEvent;
use App\Models\ExamRegistration;
use App\Services\App\ExamProposals;
use App\Support\ValidationMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kỳ sát hạch của trường: giáo viên đề xuất và xếp học viên, AMI duyệt và nhập kết quả. */
class ExamController extends TeacherWebController
{
    /** Kết quả chung của một lượt thi => [màu, nhãn]. */
    public const OUTCOMES = ['passed' => ['t-ok', 'Đỗ'], 'failed' => ['t-r', 'Trượt'], 'waiting' => ['t-n', 'Chờ kết quả']];

    public function __construct(private ExamProposals $proposals) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải kỳ sát hạch', function () use ($request) {
            $status = ExamEventStatus::tryFrom((string) $request->query('status', ''));
            $query = fn (): Builder => $this->proposals->query($this->teacher());

            return view('teacher.exams', [
                'status' => $status,
                'counts' => $query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'exams' => $query()->with('creator:id,name')->withCount('registrations')->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->orderByDesc('starts_at')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form kỳ thi', fn () => view('teacher.exam-form', ['classes' => $this->proposals->classes($this->teacher()), 'school' => $this->teacher()->school]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryApp('đề xuất kỳ thi', function () use ($request) {
            $exam = $this->proposals->create($this->teacher(), $request->all());

            return $this->done($request, 'teacher.exams.show', ['exam' => $exam->id], 'Đã gửi kỳ thi, chờ AMI duyệt. Hãy xếp học viên bên dưới.');
        });
    }

    public function show(int $exam): View
    {
        return $this->tryAction('mở kỳ thi', function () use ($exam) {
            $model = $this->find($exam)->load(['registrations.student.enrollment', 'creator']);

            return view('teacher.exam', ['exam' => $model, 'candidates' => $model->status === ExamEventStatus::Pending ? $this->proposals->candidates($model) : collect()]);
        });
    }

    public function addStudent(Request $request, int $exam): RedirectResponse
    {
        return $this->tryApp('xếp học viên vào kỳ thi', function () use ($request, $exam) {
            $input = $request->validate(['student_id' => ['required', 'integer']], ValidationMessages::ALL, ['student_id' => 'học viên']);
            $student = $this->proposals->addStudent($this->find($exam), (int) $input['student_id']);

            return $this->done($request, 'teacher.exams.show', ['exam' => $exam], "Đã xếp {$student->name}.");
        });
    }

    public function results(Request $request): View
    {
        return $this->tryAction('tải kết quả thi', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $class = (string) $request->query('class', '');
            $teacher = $this->teacher();

            return view('teacher.exam-results', [
                'term' => $term,
                'class' => $class,
                'classes' => $this->proposals->classes($teacher),
                'registrations' => ExamRegistration::query()->select('exam_registrations.*')->join('exam_events', 'exam_events.id', '=', 'exam_registrations.exam_event_id')
                    ->where('exam_events.exam_school_id', $teacher->exam_school_id)->whereIn('exam_events.status', [ExamEventStatus::Approved, ExamEventStatus::Finished])->where('exam_events.starts_at', '<=', now())
                    ->when($class !== '', fn (Builder $query) => $query->where('exam_events.license_class_code', $class))
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('exam_events.name', 'like', "%{$term}%")->orWhereHas('student', fn (Builder $query) => $query->where('name', 'like', "%{$term}%"))))
                    ->with(['event', 'student.enrollment'])->orderByDesc('exam_events.starts_at')->orderByDesc('exam_registrations.id')->paginate(20)->withQueryString(),
            ]);
        });
    }

    private function find(int $id): ExamEvent
    {
        return $this->proposals->query($this->teacher())->findOrFail($id);
    }
}
