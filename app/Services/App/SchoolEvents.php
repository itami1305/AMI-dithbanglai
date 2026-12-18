<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\SchoolEventKind;
use App\Enums\TrainingProgram;
use App\Enums\VolumeState;
use App\Exceptions\ApiException;
use App\Models\SchoolEvent;
use App\Models\SchoolEventStudent;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\ValidationMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Buổi chạy chip và đợt thi tốt nghiệp của trường, chỉ giáo viên điều hành.
 * Kết quả ở đây là việc của trường: không cộng giờ học và không thay điều kiện xếp thi sát hạch của AMI.
 */
class SchoolEvents
{
    public function __construct(private SchoolStudents $students, private SchoolManagement $management, private TrainingVolume $volume, private AppNotifier $notifier) {}

    /** @return Builder<SchoolEvent> */
    public function query(Teacher $manager, SchoolEventKind $kind): Builder
    {
        return SchoolEvent::query()->where('exam_school_id', $manager->exam_school_id)->where('kind', $kind);
    }

    /** @return list<string> thi tốt nghiệp chỉ có ở hạng ô tô */
    public function classes(Teacher $manager, SchoolEventKind $kind): array
    {
        $motorcycle = array_map(fn (TrainingProgram $program): string => $program->licenseClass(), array_filter(TrainingProgram::cases(), fn (TrainingProgram $program): bool => $program->isMotorcycle()));

        return array_values($kind === SchoolEventKind::Graduation ? array_diff($this->management->classes($manager->school), $motorcycle) : $this->management->classes($manager->school));
    }

    /** @param  array<string, mixed>  $input */
    public function save(Teacher $manager, SchoolEventKind $kind, array $input, ?int $id = null): SchoolEvent
    {
        $chip = $kind === SchoolEventKind::Chip;
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'],
            'license_class_code' => [$chip ? 'nullable' : 'required', Rule::in($this->classes($manager, $kind))],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:200'],
            'capacity' => [$chip ? 'required' : 'nullable', 'integer', 'min:1', 'max:500'],
            'vehicle_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ValidationMessages::ALL, ['name' => 'tên', 'license_class_code' => 'hạng', 'date' => 'ngày', 'start' => 'giờ bắt đầu', 'end' => 'giờ kết thúc', 'location' => 'địa điểm', 'capacity' => 'sức chứa', 'vehicle_count' => 'số xe', 'note' => 'ghi chú'])->validate();
        $start = Carbon::parse("{$data['date']} {$data['start']}");
        $end = Carbon::parse("{$data['date']} {$data['end']}");
        if ($end->lessThanOrEqualTo($start)) {
            throw new ApiException(422, 'validation_failed', 'Giờ kết thúc phải sau giờ bắt đầu.');
        }
        if ($start->isPast()) {
            throw new ApiException(422, 'validation_failed', 'Giờ bắt đầu phải sau thời điểm hiện tại.');
        }
        $data = ['starts_at' => $start, 'ends_at' => $end] + array_diff_key($data, array_flip(['date', 'start', 'end']));

        return DB::transaction(function () use ($manager, $kind, $data, $start, $end, $id): SchoolEvent {
            if ($id === null) {
                return SchoolEvent::create(['exam_school_id' => $manager->exam_school_id, 'created_by_teacher_id' => $manager->id, 'kind' => $kind] + $data);
            }
            $event = $this->query($manager, $kind)->lockForUpdate()->findOrFail($id);
            if ($event->state() !== 'upcoming') {
                throw new ApiException(409, 'event_closed', 'Chỉ sửa được khi chưa tới giờ và chưa hủy.');
            }
            $entries = $event->entries()->with('student.account')->get();
            if ($entries->isNotEmpty() && ($data['license_class_code'] ?? null) !== $event->license_class_code) {
                throw new ApiException(409, 'event_in_use', 'Đã có học viên nên không đổi được hạng.');
            }
            if (($data['capacity'] ?? null) !== null && $data['capacity'] < $entries->count()) {
                throw new ApiException(409, 'event_in_use', "Đã xếp {$entries->count()} học viên, sức chứa không được ít hơn.");
            }
            $moved = ! $event->starts_at->equalTo($start) || ! $event->ends_at->equalTo($end) || $event->location !== $data['location'];
            $event->update($data);
            if ($moved) {
                $entries->each(fn (SchoolEventStudent $entry) => $this->notifier->send($entry->student, "Đổi lịch {$kind->unit()}", "{$event->name}: {$event->timeLabel()} tại {$event->location}."));
            }

            return $event;
        });
    }

    /**
     * Học viên đang học đúng hạng, chưa có trong danh sách; người xếp được đứng trước.
     *
     * @return Collection<int, array{id: int, name: string, course_code: string|null, issue: string|null, warning: string|null}>
     */
    public function candidates(Teacher $manager, SchoolEvent $event): Collection
    {
        return $this->eligible($manager, $event)->whereNotIn('students.id', $event->entries()->select('student_id'))
            ->with(['enrollment', 'bookings.session', 'bookings.latestResult'])->orderBy('name')->get()->toBase()
            ->map(fn (Student $student): array => [
                'id' => $student->id,
                'name' => $student->name,
                'course_code' => $student->enrollment->course_code,
                'issue' => $this->issue($event, $student),
                'warning' => $event->kind === SchoolEventKind::Graduation ? $this->volumeWarning($student) : null,
            ])->sortBy(fn (array $row): int => $row['issue'] === null ? 0 : 1)->values();
    }

    /**
     * Một người không xếp được thì cả nhóm dừng, báo tên và lý do.
     *
     * @param  array<string, mixed>  $input
     */
    public function addStudents(Teacher $manager, SchoolEvent $event, array $input): int
    {
        $ids = array_map(intval(...), Validator::make($input, ['student_ids' => ['required', 'array', 'min:1', 'max:200'], 'student_ids.*' => ['integer', 'distinct']], ValidationMessages::ALL, ['student_ids' => 'học viên', 'student_ids.*' => 'học viên'])->validate()['student_ids']);

        return DB::transaction(function () use ($manager, $event, $ids): int {
            // Khóa học viên trước, buổi sau, cùng thứ tự với BookingService.
            $students = Student::query()->whereKey($this->eligible($manager, $event)->whereKey($ids)->pluck('students.id'))->with(['enrollment', 'account'])->orderBy('id')->lockForUpdate()->get();
            $event = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($event->state() !== 'upcoming') {
                throw new ApiException(409, 'event_closed', 'Chỉ xếp được học viên khi chưa tới giờ và chưa hủy.');
            }
            if ($students->count() !== count($ids)) {
                throw new ApiException(422, 'validation_failed', 'Có học viên không còn học tại trường hoặc khác hạng. Hãy tải lại danh sách.');
            }
            $students = $students->whereNotIn('id', $event->entries()->pluck('student_id'));
            $issues = $students->map(fn (Student $student): ?string => ($issue = $this->issue($event, $student)) === null ? null : "{$student->name}: {$issue}")->filter();
            if ($issues->isNotEmpty()) {
                throw new ApiException(422, 'validation_failed', $issues->implode('; ').'. Bỏ chọn rồi lưu lại.');
            }
            $total = $event->entries()->count() + $students->count();
            if ($event->capacity !== null && $total > $event->capacity) {
                throw new ApiException(409, 'event_full', 'Chỉ còn '.max(0, $event->capacity - $event->entries()->count()).' chỗ.');
            }
            foreach ($students as $student) {
                $event->entries()->create(['student_id' => $student->id]);
                $this->notifier->send($student, "Bạn có lịch {$event->kind->unit()}", "{$event->name}: {$event->timeLabel()} tại {$event->location}.");
            }

            return $students->count();
        });
    }

    public function removeStudent(SchoolEvent $event, int $entryId): void
    {
        DB::transaction(function () use ($event, $entryId): void {
            $event = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            $entry = $event->entries()->with('student.account')->findOrFail($entryId);
            if ($event->state() !== 'upcoming') {
                throw new ApiException(409, 'event_closed', 'Đã tới giờ nên không bỏ học viên được. Nếu học viên không đến, hãy ghi Vắng.');
            }
            $entry->delete();
            $this->notifier->send($entry->student, "Bạn không còn trong {$event->kind->unit()}", "{$event->name}, {$event->timeLabel()}. Cần hỏi thêm thì liên hệ trường.");
        });
    }

    /**
     * Ghi kết quả từ đúng ngày tổ chức. Đổi kết quả đã ghi phải có lý do. Đủ kết quả thì tự hoàn thành.
     *
     * @param  array<string, mixed>  $input
     */
    public function record(SchoolEvent $event, array $input): int
    {
        $data = Validator::make($input, [
            'results' => ['required', 'array'],
            'results.*' => ['nullable', Rule::in(array_keys($event->kind->results()))],
            'edit_reason' => ['nullable', 'string', 'max:255'],
        ], ValidationMessages::ALL, ['results' => 'kết quả', 'results.*' => 'kết quả', 'edit_reason' => 'lý do sửa'])->validate();

        return DB::transaction(function () use ($event, $data): int {
            $event = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            if (! $event->recordable()) {
                throw new ApiException(409, 'event_not_recordable', $event->cancelled_at ? 'Buổi này đã hủy.' : 'Ghi được kết quả từ ngày '.$event->starts_at->format('d/m/Y').'.');
            }
            $changed = $event->entries()->with('student.account')->get()->filter(fn (SchoolEventStudent $entry): bool => array_key_exists($entry->id, $data['results']) && ($data['results'][$entry->id] ?: null) !== $entry->result);
            $edits = $changed->whereNotNull('result');
            if ($edits->isNotEmpty() && blank($data['edit_reason'] ?? null)) {
                throw new ApiException(422, 'validation_failed', 'Cần nhập lý do khi sửa kết quả đã ghi.');
            }
            foreach ($changed as $entry) {
                $edited = $entry->result !== null;
                $result = $data['results'][$entry->id] ?: null;
                $entry->update(['result' => $result, 'edit_reason' => $edited ? $data['edit_reason'] : null]);
                if ($result !== null) {
                    $this->notifier->send($entry->student, "Đã có kết quả {$event->kind->unit()}", "{$event->name}: {$event->kind->results()[$result]}.");
                }
            }
            $done = $event->entries()->exists() && $event->entries()->whereNull('result')->doesntExist();
            if ($done !== ($event->finished_at !== null)) {
                $event->update(['finished_at' => $done ? now() : null]);
            }

            return $changed->count();
        });
    }

    /** @param  array<string, mixed>  $input */
    public function cancel(SchoolEvent $event, array $input): void
    {
        $reason = Validator::make($input, ['reason' => ['required', 'string', 'max:200']], ValidationMessages::ALL, ['reason' => 'lý do hủy'])->validate()['reason'];
        DB::transaction(function () use ($event, $reason): void {
            $event = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($event->cancelled_at !== null || $event->entries()->whereNotNull('result')->exists()) {
                throw new ApiException(409, 'event_closed', 'Chỉ hủy được khi chưa ghi kết quả nào.');
            }
            $event->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
            $event->entries()->with('student.account')->get()
                ->each(fn (SchoolEventStudent $entry) => $this->notifier->send($entry->student, "Đã hủy {$event->kind->unit()}", "{$event->name}, {$event->timeLabel()}. Lý do: {$reason}."));
        });
    }

    /** @return Builder<Student> */
    private function eligible(Teacher $manager, SchoolEvent $event): Builder
    {
        return $this->students->query($manager)
            ->when($event->license_class_code, fn (Builder $query, string $class) => $query->whereHas('enrollment', fn (Builder $query) => $query->where('license_class_code', $class)));
    }

    /** Lý do không xếp được học viên; null là xếp được. */
    private function issue(SchoolEvent $event, Student $student): ?string
    {
        $entries = SchoolEventStudent::query()->where('student_id', $student->id);

        if ($event->kind === SchoolEventKind::Graduation) {
            $same = fn (Builder $query) => $query->where('kind', SchoolEventKind::Graduation)->where('license_class_code', $event->license_class_code)->whereNull('cancelled_at');

            return match (true) {
                (clone $entries)->where('result', 'passed')->whereHas('event', $same)->exists() => 'đã đỗ tốt nghiệp',
                (clone $entries)->whereNull('result')->whereHas('event', $same)->exists() => 'đang ở đợt thi tốt nghiệp khác',
                default => null,
            };
        }
        $overlap = fn (Builder $query) => $query->whereNull('cancelled_at')->where('starts_at', '<', $event->ends_at)->where('ends_at', '>', $event->starts_at);

        return match (true) {
            $entries->whereHas('event', $overlap)->exists() => 'có buổi khác của trường trùng giờ',
            $student->bookings()->whereIn('status', BookingStatus::ACTIVE)->whereHas('session', $overlap)->exists() => 'có ca học trùng giờ',
            default => null,
        };
    }

    private function volumeWarning(Student $student): ?string
    {
        $state = $this->volume->evaluate($student)['state'];

        return $state === VolumeState::Enough ? null : 'Khối lượng học: '.mb_strtolower($state->label());
    }
}
