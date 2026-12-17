<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExamSchoolRequest;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Services\App\SchoolManagerAccounts;
use App\Support\FileUpload;
use App\Support\SystemLog;
use App\Support\VietnamAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamSchoolController extends Controller
{
    private const DISK = 'local';

    public function __construct(private SchoolManagerAccounts $managers) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách trường', function () use ($request) {
            $filters = [
                'q' => trim((string) $request->query('q', '')),
                'province_code' => (string) $request->query('province_code', ''),
                'type' => (string) $request->query('type', ''),
                'eligibility' => (string) $request->query('eligibility', ''),
            ];
            $status = SchoolStatus::tryFrom((string) $request->query('status', ''));

            $schools = ExamSchool::query()->with('licenseClasses:id,code')
                ->when($filters['q'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$filters['q'].'%')
                    ->orWhere('code', 'like', '%'.$filters['q'].'%')
                    ->orWhere('legal_name', 'like', '%'.$filters['q'].'%')
                    ->orWhere('tax_code', 'like', '%'.$filters['q'].'%')
                    ->orWhere('training_license_no', 'like', '%'.$filters['q'].'%')))
                ->when($filters['province_code'] !== '', fn (Builder $query) => $query->where('province_code', $filters['province_code']))
                ->when($status, fn (Builder $query, SchoolStatus $status) => $query->where('status', $status->value))
                ->when(SchoolType::tryFrom($filters['type']), fn (Builder $query, SchoolType $type) => $query->where('type', $type->value))
                ->when($filters['eligibility'] === 'eligible', fn (Builder $query) => $query->eligibleToTrain())
                ->when($filters['eligibility'] === 'ineligible', fn (Builder $query) => $query
                    ->where('type', '!=', SchoolType::ExamCenter->value)
                    ->whereNotIn('id', ExamSchool::query()->eligibleToTrain()->select('id')))
                ->when($filters['eligibility'] === 'expiring', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereBetween('training_license_expires_at', [today(), today()->addDays(ExamSchool::EXPIRY_WARNING_DAYS)])
                    ->orWhereBetween('exam_center_cert_expires_at', [today(), today()->addDays(ExamSchool::EXPIRY_WARNING_DAYS)])))
                ->orderBy('province')->orderBy('name')
                ->paginate(20)->withQueryString();

            return view('admin.schools.index', [
                'schools' => $schools,
                'filters' => $filters,
                'status' => $status,
                'counts' => ExamSchool::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'provinces' => VietnamAddress::provinces(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form thêm trường', function () {
            return $this->form(new ExamSchool);
        });
    }

    public function store(ExamSchoolRequest $request): RedirectResponse
    {
        return $this->tryAction('thêm trường', function () use ($request) {
            $school = new ExamSchool;
            $this->save($request, $school);

            return $this->back($request, $school, $this->withManager($school, 'Đã thêm trường.'));
        });
    }

    public function edit(ExamSchool $school): View
    {
        return $this->tryAction('mở thông tin trường', function () use ($school) {
            return $this->form($school->load(['licenseClasses:id', 'verifier:id,name']));
        });
    }

    public function update(ExamSchoolRequest $request, ExamSchool $school): RedirectResponse
    {
        return $this->tryAction('lưu thông tin trường', function () use ($request, $school) {
            $this->save($request, $school);

            return $this->back($request, $school, $this->withManager($school, 'Đã lưu thông tin trường.'));
        });
    }

    /**
     * Approve a school registered from the website so it appears on the public list.
     */
    public function approve(Request $request, ExamSchool $school): RedirectResponse
    {
        return $this->tryAction('duyệt trường', function () use ($request, $school) {
            abort_unless($school->status === SchoolStatus::Pending, 422);
            $school->update(['status' => SchoolStatus::Active]);

            return redirect()->route('admin.schools.index', array_filter(['status' => $request->input('return_status')]))
                ->with('status', $this->withManager($school, "Đã duyệt trường {$school->name}."));
        });
    }

    /**
     * Stream an uploaded licence scan; scans are private and only reachable through the admin.
     */
    public function file(ExamSchool $school, string $kind): StreamedResponse
    {
        return $this->tryAction('tải file giấy phép', function () use ($school, $kind) {
            abort_unless(in_array($kind, ExamSchoolRequest::FILES, true) && $school->$kind, 404);
            abort_unless(Storage::disk(self::DISK)->exists($school->$kind), 404);

            return Storage::disk(self::DISK)->response($school->$kind);
        });
    }

    private function withManager(ExamSchool $school, string $status): string
    {
        $message = trim($status.' '.$this->managers->ensure($school));
        $this->managers->flashCreated();

        return $message;
    }

    private function form(ExamSchool $school): View
    {
        return view('admin.schools.form', [
            'school' => $school,
            'manager' => $school->exists ? $school->managers()->with('account')->oldest('id')->first() : null,
            'licenseClasses' => LicenseClass::query()->orderBy('sort_order')->get(['id', 'code', 'name']),
            'types' => SchoolType::cases(),
            'statuses' => SchoolStatus::cases(),
        ]);
    }

    private function save(ExamSchoolRequest $request, ExamSchool $school): void
    {
        $data = $request->safe()->except([
            ...ExamSchoolRequest::FILES, 'remove_training_license_file', 'remove_exam_center_cert_file',
            'license_classes', 'verified', 'province_code', 'ward_id', 'address_detail',
        ]);
        $data['has_dat'] = $request->boolean('has_dat');
        $data += VietnamAddress::attributes($request->validated());

        if (! $request->boolean('verified')) {
            $data += ['verified_at' => null, 'verified_by' => null];
        } elseif ($school->verified_at === null) {
            $data += ['verified_at' => now(), 'verified_by' => $request->user('admin')->id];
        }

        $school->fill($data)->save();
        $synced = $school->licenseClasses()->sync($request->validated('license_classes', []));
        if ($synced['attached'] || $synced['detached']) {
            SystemLog::audit('data.synced', ['model' => 'ExamSchool', 'id' => $school->id, 'relation' => 'licenseClasses'] + $synced);
        }

        foreach (ExamSchoolRequest::FILES as $column) {
            $upload = $request->file($column);
            $old = $school->$column;
            if ($upload === null && ! $request->boolean("remove_{$column}")) {
                continue;
            }
            $school->update([$column => $upload ? FileUpload::store($upload, "exam-schools/{$school->id}", self::DISK) : null]);
            if ($old) {
                Storage::disk(self::DISK)->delete($old);
            }
        }
    }

    /**
     * Back to the form inside the iframe modal, or to the list when the form was opened directly.
     */
    private function back(Request $request, ExamSchool $school, string $status): RedirectResponse
    {
        return $request->boolean('modal')
            ? redirect()->route('admin.schools.edit', ['school' => $school, 'modal' => 1, 'saved' => 1])->with('status', $status)
            : redirect()->route('admin.schools.index')->with('status', $status);
    }
}
