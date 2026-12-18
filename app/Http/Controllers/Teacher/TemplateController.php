<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\TrainingType;
use App\Models\SessionTemplate;
use App\Services\App\TeacherSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ca mẫu hằng tuần và ngày nghỉ của chính giáo viên. */
class TemplateController extends TeacherWebController
{
    public function __construct(private TeacherSchedule $schedule) {}

    public function index(): View
    {
        return $this->tryAction('tải ca mẫu', fn () => view('teacher.templates', [
            'templates' => $this->teacher()->sessionTemplates()->with('vehicle')->get(),
            'daysOff' => $this->teacher()->daysOff()->whereDate('day', '>=', today())->get(),
        ]));
    }

    public function create(): View
    {
        return $this->tryAction('mở form ca mẫu', fn () => $this->form(new SessionTemplate([
            'type' => TrainingType::Yard, 'weekday' => 1, 'capacity' => 1, 'cancel_hours' => 12, 'location' => $this->teacher()->training_ground,
        ])));
    }

    public function edit(int $template): View
    {
        return $this->tryAction('mở ca mẫu', fn () => $this->form($this->teacher()->sessionTemplates()->findOrFail($template)));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryApp('thêm ca mẫu', fn () => $this->saved($request, $this->schedule->saveTemplate($this->teacher(), $request->all()), 'Đã thêm ca mẫu.'));
    }

    public function update(Request $request, int $template): RedirectResponse
    {
        return $this->tryApp('lưu ca mẫu', fn () => $this->saved($request, $this->schedule->saveTemplate($this->teacher(), $request->all(), $template), 'Đã lưu ca mẫu. Các ca đã mở trước đó giữ nguyên.'));
    }

    public function destroy(int $template): RedirectResponse
    {
        return $this->tryApp('xóa ca mẫu', function () use ($template) {
            $this->teacher()->sessionTemplates()->findOrFail($template)->delete();

            return redirect()->route('teacher.templates.index')->with('status', 'Đã xóa ca mẫu. Các ca đã mở trước đó giữ nguyên.');
        });
    }

    public function generate(Request $request): RedirectResponse
    {
        return $this->tryApp('mở ca từ mẫu', function () use ($request) {
            ['created' => $created, 'skipped' => $skipped] = $this->schedule->generate($this->teacher(), $request->all());

            return redirect()->route('teacher.templates.index')->with('status', $created > 0 ? "Đã mở {$created} ca." : 'Không có ca nào mới để mở.')->with('skipped', $skipped);
        });
    }

    public function storeDayOff(Request $request): RedirectResponse
    {
        return $this->tryApp('báo ngày nghỉ', function () use ($request) {
            $open = $this->schedule->addDayOff($this->teacher(), $request->all());

            return redirect()->route('teacher.templates.index')->with('status', 'Đã báo nghỉ.'.($open > 0 ? " Ngày này còn {$open} ca đã khai, hãy mở Lịch dạy để hủy nếu không dạy." : ''));
        });
    }

    public function destroyDayOff(int $day): RedirectResponse
    {
        return $this->tryApp('bỏ ngày nghỉ', function () use ($day) {
            $this->teacher()->daysOff()->findOrFail($day)->delete();

            return redirect()->route('teacher.templates.index')->with('status', 'Đã bỏ ngày nghỉ.');
        });
    }

    private function form(SessionTemplate $template): View
    {
        return view('teacher.template-form', ['template' => $template, 'teacher' => $this->teacher(), 'vehicles' => $this->schedule->vehicles($this->teacher())]);
    }

    private function saved(Request $request, SessionTemplate $template, string $status): RedirectResponse
    {
        return $this->done($request, 'teacher.templates.edit', ['template' => $template->id], $status);
    }
}
