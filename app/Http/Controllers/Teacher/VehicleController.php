<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\VehicleStatus;
use App\Models\TrainingVehicle;
use App\Services\App\SchoolManagement;
use App\Services\App\SchoolResources;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Xe tập lái của trường, chỉ giáo viên điều hành. */
class VehicleController extends TeacherWebController
{
    public function __construct(private SchoolResources $resources, private SchoolManagement $management) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách xe', function () use ($request) {
            $school = $this->teacher()->school;
            $term = trim((string) $request->query('q', ''));
            $status = VehicleStatus::tryFrom((string) $request->query('status', ''));
            $expiring = $request->boolean('expiring');
            $limit = today()->addDays(TrainingVehicle::WARNING_DAYS);
            $expires = fn (Builder $query) => $query->where('status', '!=', VehicleStatus::Retired)->where(fn (Builder $query) => $query->whereDate('permit_expires_on', '<=', $limit)->orWhereDate('inspection_expires_on', '<=', $limit));

            return view('teacher.vehicles', [
                'term' => $term,
                'status' => $status,
                'expiring' => $expiring,
                'counts' => $school->vehicles()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'expiringTotal' => $school->vehicles()->where($expires)->count(),
                'vehicles' => $school->vehicles()->with('teacher:id,name')
                    ->withCount(['sessions as upcoming_count' => fn (Builder $query) => $query->notCancelled()->where('starts_at', '>', now())])
                    ->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->when($expiring, fn (Builder $query) => $query->where($expires))
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('plate', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
                    ->orderBy('plate')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form thêm xe', fn () => $this->form(new TrainingVehicle));
    }

    public function edit(int $vehicle): View
    {
        return $this->tryAction('mở xe', fn () => $this->form($this->teacher()->school->vehicles()->findOrFail($vehicle)));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryApp('thêm xe', fn () => $this->saved($request, $this->resources->saveVehicle($this->teacher(), $request->all()), 'Đã thêm xe'));
    }

    public function update(Request $request, int $vehicle): RedirectResponse
    {
        return $this->tryApp('lưu xe', fn () => $this->saved($request, $this->resources->saveVehicle($this->teacher(), $request->all(), $vehicle), 'Đã lưu xe'));
    }

    private function form(TrainingVehicle $vehicle): View
    {
        return view('teacher.vehicle-form', ['vehicle' => $vehicle, 'classes' => $this->management->classes($this->teacher()->school), 'teachers' => $this->resources->teachers($this->teacher())]);
    }

    private function saved(Request $request, TrainingVehicle $vehicle, string $action): RedirectResponse
    {
        $upcoming = $vehicle->status === VehicleStatus::Active ? 0 : $vehicle->sessions()->notCancelled()->where('starts_at', '>', now())->count();

        return $this->done($request, 'teacher.vehicles.edit', ['vehicle' => $vehicle->id], "{$action} {$vehicle->plate}.".($upcoming > 0 ? " Xe còn gắn với {$upcoming} ca sắp tới, hãy báo giáo viên đổi xe." : ''));
    }
}
