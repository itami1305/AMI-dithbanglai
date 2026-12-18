<?php

namespace App\Services\App;

use App\Enums\TeacherStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\ApiException;
use App\Models\Enrollment;
use App\Models\SchoolEvent;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingGroup;
use App\Models\TrainingVehicle;
use App\Support\ValidationMessages;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Xe tập lái, lớp trong khóa và giấy phép dạy lái của trường, chỉ giáo viên điều hành.
 * Mọi truy vấn giới hạn trong trường của $manager.
 */
class SchoolResources
{
    public function __construct(private SchoolManagement $management) {}

    /** @return Collection<int, Teacher> giáo viên đã duyệt của trường, kể cả điều hành */
    public function teachers(Teacher $manager): Collection
    {
        return Teacher::query()->where('exam_school_id', $manager->exam_school_id)->where('status', TeacherStatus::Approved)->orderBy('name')->get();
    }

    /** @param  array<string, mixed>  $input */
    public function saveVehicle(Teacher $manager, array $input, ?int $id = null): TrainingVehicle
    {
        $vehicle = $id === null ? $manager->school->vehicles()->make() : $manager->school->vehicles()->findOrFail($id);
        $data = $this->validate($input, [
            'plate' => ['required', 'string', 'max:20'],
            'name' => ['nullable', 'string', 'max:100'],
            'license_class_code' => ['required', Rule::in([...$this->management->classes($manager->school), ...array_filter([$vehicle->license_class_code])])],
            'transmission' => ['required', Rule::in(array_keys(TrainingVehicle::TRANSMISSIONS))],
            'teacher_id' => ['nullable', 'integer', Rule::in([...$this->teachers($manager)->modelKeys(), ...array_filter([$vehicle->teacher_id])])],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
            'permit_no' => ['nullable', 'string', 'max:50'],
            'permit_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'inspection_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['plate' => 'biển số', 'name' => 'tên xe', 'license_class_code' => 'hạng', 'transmission' => 'hộp số', 'teacher_id' => 'giáo viên phụ trách', 'status' => 'trạng thái', 'permit_no' => 'số giấy phép', 'permit_expires_on' => 'hạn giấy phép', 'inspection_expires_on' => 'hạn đăng kiểm', 'note' => 'ghi chú']);
        $vehicle->fill(['plate' => TrainingVehicle::normalizePlate($data['plate'])] + $data);

        return $this->unique(function () use ($vehicle): TrainingVehicle {
            $vehicle->save();

            return $vehicle;
        }, 'Trường đã có xe mang biển số này.');
    }

    /** @param  array<string, mixed>  $input */
    public function savePermit(Teacher $manager, int $teacherId, array $input): Teacher
    {
        $teacher = Teacher::query()->where('exam_school_id', $manager->exam_school_id)->findOrFail($teacherId);
        $teacher->update($this->validate($input, [
            'teaching_permit_no' => ['nullable', 'required_with:teaching_permit_expires_on', 'string', 'max:50'],
            'teaching_permit_expires_on' => ['nullable', 'date_format:Y-m-d'],
        ], ['teaching_permit_no' => 'số giấy phép', 'teaching_permit_expires_on' => 'ngày hết hạn']));

        return $teacher;
    }

    /** @param  array<string, mixed>  $input */
    public function saveGroup(Teacher $manager, TrainingCourse $course, array $input, ?int $id = null): TrainingGroup
    {
        $group = $id === null ? $course->groups()->make() : $course->groups()->findOrFail($id);
        $data = $this->validate($input, [
            'name' => ['required', 'string', 'max:100'],
            'teacher_id' => ['nullable', 'integer', Rule::in([...$this->teachers($manager)->modelKeys(), ...array_filter([$group->teacher_id])])],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['name' => 'tên lớp', 'teacher_id' => 'giáo viên phụ trách', 'note' => 'ghi chú']);

        return $this->unique(function () use ($group, $data): TrainingGroup {
            $group->fill($data)->save();

            return $group;
        }, 'Khóa đã có lớp dùng tên này.');
    }

    public function deleteGroup(TrainingCourse $course, int $id): TrainingGroup
    {
        return DB::transaction(function () use ($course, $id): TrainingGroup {
            $group = $course->groups()->lockForUpdate()->findOrFail($id);
            if ($group->enrollments()->exists()) {
                throw new ApiException(409, 'group_in_use', "{$group->name} còn học viên. Chuyển học viên sang lớp khác trước khi xóa.");
            }
            $group->delete();

            return $group;
        });
    }

    /**
     * Chuyển học viên đang học của khóa vào một lớp; không chọn lớp là đưa ra khỏi lớp.
     *
     * @param  array<string, mixed>  $input
     */
    public function assignGroup(TrainingCourse $course, array $input): int
    {
        $data = $this->validate($input, [
            'training_group_id' => ['nullable', 'integer'],
            'enrollment_ids' => ['required', 'array', 'min:1', 'max:500'],
            'enrollment_ids.*' => ['integer', 'distinct'],
        ], ['training_group_id' => 'lớp', 'enrollment_ids' => 'học viên', 'enrollment_ids.*' => 'học viên']);

        return DB::transaction(function () use ($course, $data): int {
            $groupId = blank($data['training_group_id'] ?? null) ? null : $course->groups()->lockForUpdate()->findOrFail((int) $data['training_group_id'])->id;
            $enrollments = $course->enrollments()->where('status', 'studying')->whereKey($data['enrollment_ids'])->lockForUpdate()->get();
            if ($enrollments->count() !== count($data['enrollment_ids'])) {
                throw new ApiException(409, 'students_changed', 'Có học viên không còn học khóa này. Hãy tải lại trang.');
            }
            $enrollments->each(fn (Enrollment $enrollment) => $enrollment->update(['training_group_id' => $groupId]));

            return $enrollments->count();
        });
    }

    /**
     * Việc chỉ xử lý được trên trang web nên không nằm trong TeacherTasks (app cũng đọc TeacherTasks).
     *
     * @return list<array{title: string, detail: string, action: string, url: string, urgent: bool, modal: bool}>
     */
    public function reminders(Teacher $manager): array
    {
        $tasks = [];
        $limit = today()->addDays(TrainingVehicle::WARNING_DAYS);
        $permits = $this->teachers($manager)->filter(fn (Teacher $teacher): bool => $teacher->teaching_permit_expires_on?->lessThanOrEqualTo($limit) === true)->sortBy('teaching_permit_expires_on');
        if ($permits->isNotEmpty()) {
            $tasks[] = [
                'title' => "{$permits->count()} giấy phép dạy lái hết hạn hoặc sắp hết hạn",
                'detail' => $permits->take(3)->map(fn (Teacher $teacher): string => "{$teacher->name} ({$teacher->teaching_permit_expires_on->format('d/m/Y')})")->implode(', ').'. Hết hạn thì giáo viên không khai được ca mới.',
                'action' => 'Xem giáo viên', 'url' => route('teacher.teachers.index', ['permit' => 1]), 'urgent' => $permits->first()->teaching_permit_expires_on->lessThan(today()), 'modal' => false,
            ];
        }
        $vehicles = $manager->school->vehicles()->where('status', '!=', VehicleStatus::Retired)
            ->where(fn (Builder $query) => $query->whereDate('permit_expires_on', '<=', $limit)->orWhereDate('inspection_expires_on', '<=', $limit))->orderBy('plate')->get();
        if ($vehicles->isNotEmpty()) {
            $tasks[] = [
                'title' => "{$vehicles->count()} xe có giấy tờ hết hạn hoặc sắp hết hạn", 'detail' => $vehicles->take(3)->pluck('plate')->implode(', ').'. Giấy tờ hết hạn thì không gắn xe vào ca được.',
                'action' => 'Xem xe', 'url' => route('teacher.vehicles.index', ['expiring' => 1]), 'urgent' => false, 'modal' => false,
            ];
        }
        $events = SchoolEvent::query()->where('exam_school_id', $manager->exam_school_id)->inState('waiting')->whereHas('entries')->orderBy('starts_at')->get();
        foreach ($events as $event) {
            $tasks[] = [
                'title' => "{$event->name} chưa ghi đủ kết quả", 'detail' => $event->kind->label().', '.$event->timeLabel().'.',
                'action' => 'Ghi kết quả', 'url' => route('teacher.events.show', ['kind' => $event->kind->value, 'event' => $event->id]), 'urgent' => true, 'modal' => true,
            ];
        }

        return $tasks;
    }

    private function unique(Closure $save, string $message): mixed
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            throw new ApiException(409, 'duplicate', $message);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules, array $attributes): array
    {
        return Validator::make($input, $rules, ValidationMessages::ALL, $attributes)->validate();
    }
}
