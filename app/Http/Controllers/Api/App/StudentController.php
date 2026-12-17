<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\BookingStatus;
use App\Enums\ExamEventStatus;
use App\Enums\TrainingType;
use App\Enums\VideoKind;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\BookingResource;
use App\Http\Resources\App\ExamEventResource;
use App\Models\BookingResult;
use App\Models\Enrollment;
use App\Models\ExamRegistration;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentInstallment;
use App\Models\StudentPayment;
use App\Models\Tip;
use App\Models\Video;
use App\Services\App\StudentProgress;
use App\Services\App\TrainingVolume;
use App\Support\AppSettings;
use App\Support\FileUpload;
use App\Support\SafeHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Throwable;

class StudentController extends ApiController
{
    public function __construct(private StudentProgress $progress, private TrainingVolume $volume) {}

    public function home(Request $request): JsonResponse
    {
        return $this->attempt('tải trang chủ', function () use ($request) {
            $student = $this->student($request);
            $next = $student->bookings()->whereIn('status', BookingStatus::ACTIVE)
                ->whereHas('session', fn ($query) => $query->notCancelled()->where('ends_at', '>', now()))
                ->with(['session.teacher', 'latestResult', 'review'])->get()
                ->sortBy('session.starts_at')->first();

            return $this->success([
                'name' => $student->name,
                'license_class' => $student->enrollment?->license_class_code,
                'course_code' => $student->enrollment?->course_code,
                'enrolled' => $student->enrollment !== null,
                'progress' => $this->progress->summary($student),
                'next_booking' => $next ? new BookingResource($next) : null,
                'debt' => $student->debt(),
                'unread' => $this->account($request)->notifications()->whereNull('read_at')->count(),
            ]);
        });
    }

    public function progress(Request $request): JsonResponse
    {
        return $this->attempt('tải tiến độ', function () use ($request) {
            $student = $this->student($request);
            $summary = $this->progress->summary($student);

            return $this->success($summary + [
                'questions' => $this->progress->questions($student),
                'official_checked_on' => $student->enrollment?->official_checked_on?->toDateString(),
                'milestones' => $this->progress->milestones($student, $summary),
                'road_log' => $this->volume->results($student)->filter(fn (BookingResult $result): bool => $result->getRelation('session')->type === TrainingType::Road)->values()->take(10)->map(fn (BookingResult $result): array => [
                    'booking_id' => $result->session_booking_id,
                    'date' => $result->getRelation('session')->starts_at->toIso8601String(),
                    'km' => $result->km,
                    'hours' => $result->hours,
                ]),
            ]);
        });
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->attempt('tải hồ sơ', fn () => $this->success($this->profileData($this->student($request))));
    }

    /** Học viên chỉ tự sửa email và địa chỉ chi tiết; các trường khác do admin quản lý. */
    public function updateProfile(Request $request): JsonResponse
    {
        return $this->attempt('lưu hồ sơ', function () use ($request) {
            $input = $this->input($request, [
                'email' => ['nullable', 'email', 'max:255'],
                'address_detail' => ['nullable', 'string', 'max:255'],
            ], ['email' => 'email', 'address_detail' => 'địa chỉ']);
            $student = $this->student($request);
            $student->update($input);

            return $this->success($this->profileData($student), 'Đã lưu thông tin.');
        });
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        return $this->attempt('tải giấy tờ lên', function () use ($request) {
            $input = $this->input($request, [
                'type' => ['required', Rule::in(array_keys(StudentDocument::TYPES))],
                'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            ], ['type' => 'loại giấy tờ', 'file' => 'giấy tờ']);
            $student = $this->student($request);
            $current = $student->documents()->where('type', $input['type'])->first();
            $old = $current?->file;
            $path = FileUpload::store($request->file('file'), "student-documents/{$student->id}", StudentDocument::DISK);

            try {
                $student->documents()->updateOrCreate(['type' => $input['type']], ['file' => $path, 'status' => 'pending', 'review_note' => null, 'expires_at' => null]);
            } catch (Throwable $e) {
                Storage::disk(StudentDocument::DISK)->delete($path);
                throw $e;
            }
            if ($old) {
                Storage::disk(StudentDocument::DISK)->delete($old);
            }

            return $this->created($this->documents($student), 'Đã tải lên. AMI sẽ kiểm tra và xác nhận.');
        });
    }

    public function tuition(Request $request): JsonResponse
    {
        return $this->attempt('tải học phí', function () use ($request) {
            $student = $this->student($request);
            $paid = (int) $student->payments()->sum('amount');
            $covered = $paid;

            return $this->success([
                'total' => (int) $student->charges()->sum('amount'),
                'paid' => $paid,
                'debt' => $student->debt(),
                'charges' => $student->charges()->get(['id', 'name', 'amount']),
                // Tiền đã đóng trừ dần vào các đợt theo hạn.
                'installments' => $student->installments()->get()->map(function (StudentInstallment $item) use (&$covered): array {
                    $isPaid = $covered >= $item->amount;
                    $remaining = $isPaid ? 0 : $item->amount - max(0, $covered);
                    $covered -= $item->amount;

                    return ['id' => $item->id, 'name' => $item->name, 'amount' => $item->amount, 'remaining' => $remaining, 'due_date' => $item->due_date->toDateString(), 'paid' => $isPaid, 'overdue' => ! $isPaid && $item->due_date->lt(today())];
                }),
                'payments' => $student->payments()->get()->map(fn (StudentPayment $payment): array => ['id' => $payment->id, 'amount' => $payment->amount, 'paid_at' => $payment->paid_at->toDateString(), 'method' => StudentPayment::METHODS[$payment->method] ?? $payment->method, 'note' => $payment->note]),
                'bank' => AppSettings::get('app_bank_account') ? [
                    'name' => AppSettings::get('app_bank_name'), 'account' => AppSettings::get('app_bank_account'), 'owner' => AppSettings::get('app_bank_owner'),
                    'content' => 'AMI HV'.$student->id,
                ] : null,
            ]);
        });
    }

    public function exams(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch thi', function () use ($request) {
            $registrations = $this->student($request)->examRegistrations()
                ->whereHas('event', fn ($query) => $query->whereIn('status', [ExamEventStatus::Approved, ExamEventStatus::Finished]))
                ->with('event.school')->get()->sortByDesc('event.starts_at')->values();

            return $this->success($registrations->map(fn (ExamRegistration $registration): array => [
                'id' => $registration->id,
                'event' => new ExamEventResource($registration->event),
                'parts' => collect(ExamRegistration::PARTS)->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label, 'result' => $registration->results[$key] ?? null])->values(),
            ]));
        });
    }

    /** Video và mẹo thi, cùng nguồn với trang Mẹo thi của website. */
    public function tips(): JsonResponse
    {
        return $this->attempt('tải video và mẹo', fn () => $this->success([
            'videos' => Video::query()->shown(VideoKind::Tip)->get()->map(fn (Video $video): array => ['id' => $video->id, 'title' => $video->title, 'youtube_id' => $video->youtubeId()]),
            'tips' => Tip::query()->shown()->get()->map(fn (Tip $tip): array => [
                'id' => $tip->id,
                'title' => $tip->title,
                'content' => trim(html_entity_decode(strip_tags((string) preg_replace(['~<li[^>]*>~i', '~</(p|li|div)>|<br\s*/?>~i'], ['• ', "\n"], SafeHtml::clean($tip->content))))),
            ]),
        ]));
    }

    /** @return array<string, mixed> */
    private function profileData(Student $student): array
    {
        $enrollment = $student->enrollment()->with(['school', 'trainingCourse'])->first();

        return [
            'name' => $student->name,
            'birth_date' => $student->birth_date?->toDateString(),
            'id_number' => $student->id_number,
            'address' => $student->fullAddress(),
            'address_detail' => $student->address_detail,
            'phone' => $student->phone,
            'email' => $student->email,
            'enrollment' => $enrollment ? [
                'license_class' => $enrollment->license_class_code,
                'school' => $enrollment->school->name,
                'course_code' => $enrollment->course_code,
                'status_label' => Enrollment::STATUSES[$enrollment->status] ?? $enrollment->status,
                'course_name' => $enrollment->trainingCourse?->name,
                'schedule' => $enrollment->trainingCourse?->studentSchedule() ?? [],
            ] : null,
            'documents' => $this->documents($student),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function documents(Student $student): array
    {
        $documents = $student->documents()->get()->keyBy('type');

        return collect(StudentDocument::TYPES)->map(function (string $label, string $type) use ($documents): array {
            $document = $documents->get($type);

            return [
                'type' => $type,
                'label' => $label,
                'status' => $document?->status ?? 'missing',
                'status_label' => $document ? StudentDocument::STATUSES[$document->status] : 'Chưa nộp',
                'review_note' => $document?->review_note,
                'submitted_at' => $document?->updated_at->toIso8601String(),
                'expires_at' => $document?->expires_at?->toDateString(),
                'file' => $document ? URL::temporarySignedRoute('api.app.files.document', now()->addMinutes(30), ['document' => $document->id], false) : null,
            ];
        })->values()->all();
    }
}
