<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\SchoolEventKind;
use App\Models\SchoolEvent;
use App\Services\App\SchoolEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Buổi chạy chip và đợt thi tốt nghiệp của trường, chỉ giáo viên điều hành. */
class EventController extends TeacherWebController
{
    public function __construct(private SchoolEvents $events) {}

    public function index(Request $request, SchoolEventKind $kind): View
    {
        return $this->tryAction("tải danh sách {$kind->unit()}", function () use ($request, $kind) {
            $state = (string) $request->query('state', '');
            $state = array_key_exists($state, SchoolEvent::STATES) ? $state : null;
            $query = fn (): Builder => $this->events->query($this->teacher(), $kind);

            return view('teacher.events', [
                'kind' => $kind,
                'state' => $state,
                'counts' => array_map(fn (string $key): int => $query()->inState($key)->count(), array_combine(array_keys(SchoolEvent::STATES), array_keys(SchoolEvent::STATES))),
                'events' => $query()->withCount(['entries', 'entries as recorded_count' => fn (Builder $query) => $query->whereNotNull('result'), 'entries as good_count' => fn (Builder $query) => $query->whereIn('result', ['present', 'passed'])])
                    ->when($state, fn (Builder $query) => $query->inState($state))->orderByDesc('starts_at')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(SchoolEventKind $kind): View
    {
        return $this->tryAction("mở form {$kind->unit()}", fn () => $this->form($kind, new SchoolEvent(['kind' => $kind])));
    }

    public function edit(SchoolEventKind $kind, int $event): View
    {
        return $this->tryAction("mở form {$kind->unit()}", fn () => $this->form($kind, $this->find($kind, $event)));
    }

    public function store(Request $request, SchoolEventKind $kind): RedirectResponse
    {
        return $this->tryApp("tạo {$kind->unit()}", fn () => $this->back($request, $this->events->save($this->teacher(), $kind, $request->all()), 'Đã tạo. Hãy xếp học viên bên dưới.'));
    }

    public function update(Request $request, SchoolEventKind $kind, int $event): RedirectResponse
    {
        return $this->tryApp("lưu {$kind->unit()}", fn () => $this->back($request, $this->events->save($this->teacher(), $kind, $request->all(), $event), 'Đã lưu.'));
    }

    public function show(SchoolEventKind $kind, int $event): View
    {
        return $this->tryAction("mở {$kind->unit()}", function () use ($kind, $event) {
            $model = $this->find($kind, $event)->load(['entries.student.enrollment']);

            return view('teacher.event', ['kind' => $kind, 'event' => $model, 'candidates' => $model->state() === 'upcoming' ? $this->events->candidates($this->teacher(), $model) : collect()]);
        });
    }

    public function addStudents(Request $request, SchoolEventKind $kind, int $event): RedirectResponse
    {
        return $this->tryApp('xếp học viên', function () use ($request, $kind, $event) {
            $model = $this->find($kind, $event);

            return $this->back($request, $model, "Đã xếp {$this->events->addStudents($this->teacher(), $model, $request->all())} học viên.");
        });
    }

    public function removeStudent(Request $request, SchoolEventKind $kind, int $event, int $entry): RedirectResponse
    {
        return $this->tryApp('bỏ học viên', function () use ($request, $kind, $event, $entry) {
            $model = $this->find($kind, $event);
            $this->events->removeStudent($model, $entry);

            return $this->back($request, $model, 'Đã bỏ học viên khỏi danh sách.');
        });
    }

    public function results(Request $request, SchoolEventKind $kind, int $event): RedirectResponse
    {
        return $this->tryApp('lưu kết quả', function () use ($request, $kind, $event) {
            $model = $this->find($kind, $event);
            $count = $this->events->record($model, $request->all());

            return $this->back($request, $model, $count > 0 ? "Đã lưu kết quả của {$count} học viên." : 'Không có kết quả nào thay đổi.');
        });
    }

    public function cancel(Request $request, SchoolEventKind $kind, int $event): RedirectResponse
    {
        return $this->tryApp("hủy {$kind->unit()}", function () use ($request, $kind, $event) {
            $model = $this->find($kind, $event);
            $this->events->cancel($model, $request->all());

            return $this->back($request, $model, 'Đã hủy và báo học viên.');
        });
    }

    private function form(SchoolEventKind $kind, SchoolEvent $event): View
    {
        return view('teacher.event-form', ['kind' => $kind, 'event' => $event, 'classes' => $this->events->classes($this->teacher(), $kind)]);
    }

    private function find(SchoolEventKind $kind, int $id): SchoolEvent
    {
        return $this->events->query($this->teacher(), $kind)->findOrFail($id);
    }

    private function back(Request $request, SchoolEvent $event, string $status): RedirectResponse
    {
        return $this->done($request, 'teacher.events.show', ['kind' => $event->kind->value, 'event' => $event->id], $status);
    }
}
