<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\TeacherStatus;
use App\Services\App\SchoolManagement;
use App\Services\App\TeacherApproval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Giáo viên của trường, chỉ giáo viên điều hành: xem và duyệt giáo viên dạy. */
class TeacherController extends TeacherWebController
{
    public function __construct(private SchoolManagement $management) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách giáo viên', function () use ($request) {
            $manager = $this->teacher();
            $term = trim((string) $request->query('q', ''));
            $status = TeacherStatus::tryFrom((string) $request->query('status', ''));

            return view('teacher.teachers', [
                'term' => $term,
                'status' => $status,
                'counts' => $this->management->teachers($manager)->reorder()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'teachers' => $this->management->teachers($manager)->withCount(['sessions' => fn (Builder $query) => $query->notCancelled()])
                    ->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('vehicle_plate', 'like', "%{$term}%")))
                    ->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function show(int $teacher, TeacherApproval $approval): View
    {
        return $this->tryAction('mở hồ sơ giáo viên', function () use ($teacher, $approval) {
            $manager = $this->teacher();
            $model = $this->management->teachers($manager)->findOrFail($teacher);

            return view('teacher.teacher', [
                'teacher' => $model,
                'canReview' => $approval->managerMay($manager, $model),
                'upcoming' => $model->sessions()->notCancelled()->where('starts_at', '>', now())->orderBy('starts_at')->withCount('holdingBookings')->limit(5)->get(),
                'taught' => $model->sessions()->notCancelled()->where('ends_at', '<', now())->count(),
            ]);
        });
    }

    public function review(Request $request, int $teacher): RedirectResponse
    {
        return $this->tryApp('duyệt giáo viên', function () use ($request, $teacher) {
            $model = $this->management->reviewTeacher($this->teacher(), $teacher, $request->all());

            return $this->done($request, 'teacher.teachers.show', ['teacher' => $model->id], $model->isApproved() ? "Đã duyệt {$model->name}." : "Đã từ chối {$model->name}.");
        });
    }
}
