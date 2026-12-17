<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Enums\TrainingProgram;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AppAccount;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lead;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Services\App\EnrollmentCourses;
use App\Services\App\SchoolStudents;
use App\Services\App\StudentTuition;
use App\Support\VietnamAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách lead', function () use ($request) {
            $status = LeadStatus::tryFrom((string) $request->query('status'));
            $assignee = (string) $request->query('assignee', '');
            $term = trim((string) $request->query('q', ''));
            $source = (string) $request->query('source', '');

            $leads = Lead::query()
                ->with(['assignee:id,name', 'student:id,lead_id', 'latestActivities:id,lead_id,type,body,created_at'])
                ->addSelect(['leads.*', 'duplicate_count' => Lead::query()->from('leads as d')->selectRaw('count(*)')
                    ->whereColumn('d.phone_normalized', 'leads.phone_normalized')->whereColumn('d.id', '!=', 'leads.id')])
                ->when($term !== '', function (Builder $query) use ($term): void {
                    $digits = Lead::normalizePhone($term);
                    $query->where(function (Builder $query) use ($term, $digits): void {
                        $query->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%');
                        if (strlen($digits) >= 3) {
                            $query->orWhere('phone_normalized', 'like', '%'.$digits.'%');
                        }
                    });
                })
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($assignee === 'me', fn (Builder $query) => $query->where('assigned_admin_id', $request->user('admin')->id))
                ->when($assignee === 'none', fn (Builder $query) => $query->whereNull('assigned_admin_id'))
                ->when($source === 'manual', fn (Builder $query) => $query->where('source', Lead::SOURCE_MANUAL))
                ->when($source === 'web', fn (Builder $query) => $query->where('source', '!=', Lead::SOURCE_MANUAL))
                ->latest()->paginate(20)->withQueryString();

            $counts = Lead::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $courseNames = Course::query()->whereIn('slug', $leads->pluck('course')->filter()->unique())->pluck('name', 'slug');
            $packageNames = $this->packageNames($leads->getCollection());

            return view('admin.leads.index', compact('leads', 'counts', 'status', 'assignee', 'term', 'source', 'courseNames', 'packageNames'));
        });
    }

    /**
     * Package names keyed by "course-slug/package-code", the pair a lead stores; a code alone is only unique per course.
     *
     * @param  Collection<int, Lead>  $leads
     * @return array<string, string>
     */
    private function packageNames(Collection $leads): array
    {
        $slugs = $leads->filter(fn (Lead $lead): bool => $lead->course && $lead->package)->pluck('course')->unique();
        if ($slugs->isEmpty()) {
            return [];
        }

        $names = [];
        foreach (Course::query()->whereIn('slug', $slugs)->with('packages:id,course_id,code,name')->get(['id', 'slug']) as $course) {
            foreach ($course->packages as $package) {
                $names["{$course->slug}/{$package->code}"] = $package->name;
            }
        }

        return $names;
    }

    public function create(Request $request): View
    {
        return $this->tryAction('mở form tạo lead', function () use ($request) {
            return view('admin.leads.create', [
                'courses' => Course::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['slug', 'name']),
                'admins' => AdminUser::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'currentAdminId' => $request->user('admin')->id,
                'provinces' => VietnamAddress::provinces(),
            ]);
        });
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryAction('tạo lead', function () use ($request) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/'],
                'email' => ['nullable', 'email', 'max:255'],
                ...VietnamAddress::rules(),
                'course' => ['nullable', 'string', Rule::exists('courses', 'slug')],
                'interest' => ['nullable', 'string', 'max:100'],
                'note' => ['nullable', 'string', 'max:1000'],
                'assigned_admin_id' => ['nullable', 'integer', Rule::exists('admin_users', 'id')->where('is_active', true)],
            ], [
                'name.required' => 'Vui lòng nhập họ tên.',
                'phone.required' => 'Vui lòng nhập số điện thoại.',
                'phone.regex' => 'Số điện thoại chưa đúng định dạng.',
                'course.exists' => 'Khóa học không tồn tại.',
            ]);

            $admin = $request->user('admin');
            $lead = DB::transaction(function () use ($data, $admin): Lead {
                $lead = Lead::create(VietnamAddress::attributes($data) + $data + ['source' => Lead::SOURCE_MANUAL]);
                $lead->log('created', $lead->assigned_admin_id ? 'Phân công cho '.$lead->assignee()->value('name') : null, $admin);

                return $lead;
            });

            return $this->back($request, $lead)->with('status', 'Đã tạo lead.');
        });
    }

    public function show(Lead $lead): View
    {
        return $this->tryAction('tải chi tiết lead', function () use ($lead) {
            return view('admin.leads.show', [
                'lead' => $lead->load(['assignee:id,name', 'student', 'activities.admin:id,name']),
                'duplicates' => $lead->duplicates()->latest()->limit(5)->get(['id', 'name', 'phone', 'email', 'status', 'created_at']),
                'courseName' => $lead->course ? Course::query()->where('slug', $lead->course)->value('name') : null,
                'packageName' => $this->packageNames(collect([$lead]))["{$lead->course}/{$lead->package}"] ?? $lead->package,
                'admins' => AdminUser::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'provinces' => VietnamAddress::provinces(),
            ]);
        });
    }

    /**
     * Wards of a province as [code, name] pairs (a list keeps the sort order in JSON).
     */
    public function wards(Request $request): JsonResponse
    {
        return $this->tryAction('tải danh sách xã/phường', function () use ($request) {
            $wards = VietnamAddress::wards((string) $request->query('province'));

            return response()->json(array_map(fn (string $code, string $name): array => [$code, $name], array_keys($wards), $wards));
        });
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        return $this->tryAction('cập nhật lead', function () use ($request, $lead) {
            $data = $request->validate([
                'email' => ['nullable', 'email', 'max:255'],
                ...VietnamAddress::rules(),
                'status' => ['required', Rule::enum(LeadStatus::class)],
                'assigned_admin_id' => ['nullable', 'integer', Rule::exists('admin_users', 'id')->where('is_active', true)],
                'appointment_at' => ['nullable', 'date', Rule::requiredIf($request->input('status') === LeadStatus::Appointment->value)],
                'lost_reason' => ['nullable', 'string', 'max:255', Rule::requiredIf($request->input('status') === LeadStatus::Lost->value)],
            ], [
                'appointment_at.required' => 'Trạng thái Hẹn gặp cần có thời gian hẹn.',
                'lost_reason.required' => 'Trạng thái Thất bại cần ghi lý do.',
            ]);

            $status = LeadStatus::from($data['status']);
            if ($lead->isConverted() && $status !== $lead->status) {
                return $this->back($request, $lead)->withErrors(['status' => 'Lead đã chuyển hồ sơ, không thể đổi trạng thái.']);
            }

            $address = VietnamAddress::attributes($data);
            if ($address['province_code'] === null && $lead->province_code === null) {
                // Keep a free-text province entered before provinces came from the data set.
                $address['province'] = $lead->province;
            }
            $data = $address + $data;
            $data['status'] = $status;
            $data['lost_reason'] = $status === LeadStatus::Lost ? $data['lost_reason'] : null;
            $data['appointment_at'] = isset($data['appointment_at']) ? Carbon::parse($data['appointment_at']) : null;
            $admin = $request->user('admin');

            DB::transaction(function () use ($lead, $data, $admin): void {
                $before = $lead->replicate();
                $lead->update($data);

                if ($before->email !== $lead->email || $before->fullAddress() !== $lead->fullAddress()) {
                    $lead->log('contact', 'Email: '.($lead->email ?? '—').' · Địa chỉ: '.($lead->fullAddress() ?? '—'), $admin);
                }
                if ($before->status !== $lead->status) {
                    $body = $before->status->label().' → '.$lead->status->label();
                    $lead->log('status', $lead->status === LeadStatus::Lost ? $body.'. Lý do: '.$lead->lost_reason : $body, $admin);
                }
                if ($before->assigned_admin_id !== $lead->assigned_admin_id) {
                    $lead->log('assignment', $lead->assigned_admin_id ? 'Phân công cho '.$lead->assignee()->value('name') : 'Bỏ phân công', $admin);
                }
                if ($before->appointment_at?->format('Y-m-d H:i') !== $lead->appointment_at?->format('Y-m-d H:i')) {
                    $lead->log('appointment', $lead->appointment_at ? 'Hẹn lúc '.$lead->appointment_at->format('d/m/Y H:i') : 'Hủy lịch hẹn', $admin);
                }
            });

            return $this->back($request, $lead)->with('status', 'Đã cập nhật lead.');
        });
    }

    public function storeNote(Request $request, Lead $lead): RedirectResponse
    {
        return $this->tryAction('thêm ghi chú lead', function () use ($request, $lead) {
            $data = $request->validate(['body' => ['required', 'string', 'max:2000']], ['body.*' => 'Ghi chú bắt buộc, tối đa 2000 ký tự.']);
            $lead->log('note', trim($data['body']), $request->user('admin'));

            return $this->back($request, $lead)->with('status', 'Đã thêm ghi chú.');
        });
    }

    public function showConvert(Lead $lead, EnrollmentCourses $courses, StudentTuition $tuition): View|RedirectResponse
    {
        return $this->tryAction('mở form tạo hồ sơ học viên', function () use ($lead, $courses, $tuition) {
            if ($lead->isConverted()) {
                return redirect()->route('admin.leads.show', $lead)->with('status', 'Lead đã được chuyển hồ sơ.');
            }

            return view('admin.leads.convert', [
                'lead' => $lead,
                'classes' => LicenseClass::query()->orderBy('sort_order')->get(['code', 'name']),
            ] + $courses->options() + $tuition->options($lead));
        });
    }

    public function convert(Request $request, Lead $lead, EnrollmentCourses $courses, StudentTuition $tuition): RedirectResponse
    {
        return $this->tryAction('chuyển lead thành hồ sơ học viên', function () use ($request, $lead, $courses, $tuition) {
            if ($lead->status !== LeadStatus::Won) {
                return redirect()->route('admin.leads.convert.form', $lead)
                    ->withInput()
                    ->withErrors(['convert' => 'Chỉ chuyển hồ sơ khi lead ở trạng thái Đã chốt.']);
            }
            if ($lead->isConverted()) {
                return $this->back($request, $lead)->withErrors(['convert' => 'Lead đã được chuyển hồ sơ.']);
            }

            $existing = Student::query()->where('phone_normalized', $lead->phone_normalized)
                ->when($lead->email, fn (Builder $query) => $query->orWhere('email', $lead->email))->first();
            if ($existing) {
                return redirect()->route('admin.leads.convert.form', $lead)
                    ->withInput()
                    ->withErrors(['convert' => "Đã có hồ sơ học viên #{$existing->id} ({$existing->name}) trùng số điện thoại hoặc email."]);
            }

            $data = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'birth_date' => ['nullable', 'date', 'before:today'],
                'id_number' => ['nullable', 'regex:/^(\d{9}|\d{12})$/'],
                'password' => ['nullable', 'string', 'min:8', 'max:100'],
                'exam_school_id' => ['nullable', 'integer', 'exists:exam_schools,id'],
                'license_class_code' => ['nullable', 'required_with:exam_school_id', 'exists:license_classes,code'],
                'training_course_id' => ['nullable', 'integer'],
                'program' => ['nullable', Rule::enum(TrainingProgram::class)],
            ], [
                'name.required' => 'Cần nhập họ tên.',
                'birth_date.before' => 'Ngày sinh không hợp lệ.',
                'id_number.regex' => 'Số CCCD/CMND phải có 12 hoặc 9 chữ số.',
                'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
                'license_class_code.required_with' => 'Đã chọn trường thì cần chọn hạng. Nếu chưa ghi danh, hãy bỏ chọn trường.',
            ]);

            $enrollment = filled($data['exam_school_id'] ?? null) ? $courses->resolve([
                'exam_school_id' => $data['exam_school_id'],
                'license_class_code' => $data['license_class_code'],
                'training_course_id' => $data['training_course_id'] ?? null,
                'program' => $data['program'] ?? null,
                'status' => array_key_first(Enrollment::STATUSES),
            ]) : null;
            $plan = $tuition->resolve($request->all());

            $admin = $request->user('admin');
            try {
                DB::transaction(function () use ($lead, $data, $admin, $enrollment, $tuition, $plan): void {
                    $student = Student::create([
                        'lead_id' => $lead->id,
                        'name' => $data['name'],
                        'birth_date' => $data['birth_date'] ?? null,
                        'id_number' => $data['id_number'] ?? null,
                        'phone' => $lead->phone,
                        'email' => $lead->email,
                        'province' => $lead->province,
                        'province_code' => $lead->province_code,
                        'ward_id' => $lead->ward_id,
                        'ward_name' => $lead->ward_name,
                        'address_detail' => $lead->address_detail,
                        'license_interest' => $lead->course ?: $lead->interest,
                        'created_by_admin_id' => $admin->id,
                    ]);

                    if (filled($data['password'] ?? null)) {
                        AppAccount::query()->create([
                            'student_id' => $student->id,
                            'role' => AppAccount::STUDENT,
                            'phone' => $student->phone,
                            'password' => $data['password'],
                        ]);
                    }

                    if ($enrollment !== null) {
                        app(SchoolStudents::class)->announce($student->enrollment()->create($enrollment));
                    }

                    if ($plan !== null) {
                        $tuition->create($student, $plan);
                    }

                    $lead->log('converted', 'Tạo hồ sơ học viên #'.$student->id.($plan === null ? ', chưa chốt học phí' : ', đã lập học phí'), $admin);
                });
            } catch (UniqueConstraintViolationException) {
                return redirect()->route('admin.leads.convert.form', $lead)
                    ->withInput()
                    ->withErrors(['convert' => 'Lead đã được chuyển hồ sơ.']);
            }

            return $this->back($request, $lead)->with('status', 'Đã tạo hồ sơ học viên.');
        });
    }

    /**
     * Return to the lead detail, staying inside the iframe modal when the form was submitted from it.
     */
    private function back(Request $request, Lead $lead): RedirectResponse
    {
        $query = $request->boolean('modal') ? ['modal' => 1, 'saved' => 1] : [];

        return redirect()->route('admin.leads.show', ['lead' => $lead] + $query);
    }
}
