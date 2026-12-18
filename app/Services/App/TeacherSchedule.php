<?php

namespace App\Services\App;

use App\Enums\TrainingType;
use App\Enums\VehicleStatus;
use App\Exceptions\ApiException;
use App\Models\SessionTemplate;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Models\TrainingVehicle;
use App\Support\ValidationMessages;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Giáo viên khai ca, ca mẫu hằng tuần và ngày nghỉ của chính mình. Dùng chung cho app và trang web. */
class TeacherSchedule
{
    /** Mở ca từ mẫu tối đa số tuần này, tính từ hôm nay. */
    public const MAX_WEEKS = 4;

    public const STUDENTS = ['student_ids' => ['nullable', 'array', 'max:100'], 'student_ids.*' => ['integer', 'distinct']];

    private const ATTRIBUTES = [
        'type' => 'loại buổi', 'content' => 'nội dung', 'location' => 'địa điểm', 'date' => 'ngày', 'start' => 'giờ bắt đầu', 'end' => 'giờ kết thúc',
        'capacity' => 'sức chứa', 'cancel_hours' => 'hạn hủy', 'student_ids' => 'học viên', 'student_ids.*' => 'học viên', 'training_vehicle_id' => 'xe',
        'weekday' => 'thứ', 'weeks' => 'số tuần', 'day' => 'ngày nghỉ', 'reason' => 'lý do',
    ];

    public function __construct(private BookingService $bookings) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: TrainingSession, 1: int} ca vừa khai và số học viên đã xếp
     */
    public function open(Teacher $teacher, array $input): array
    {
        $data = $this->validate($input, ['date' => ['required', 'date_format:Y-m-d']] + $this->slotRules($input) + self::STUDENTS);
        $this->assertOrder($data);
        $start = Carbon::parse("{$data['date']} {$data['start']}");
        $end = Carbon::parse("{$data['date']} {$data['end']}");
        if ($start->isPast()) {
            throw new ApiException(422, 'validation_failed', 'Ca học phải bắt đầu sau thời điểm hiện tại.', ['start' => ['Giờ bắt đầu đã qua.']]);
        }
        $chosen = array_map(intval(...), $data['student_ids'] ?? []);

        $session = DB::transaction(function () use ($teacher, $data, $chosen, $start, $end): TrainingSession {
            $teacher = Teacher::query()->lockForUpdate()->findOrFail($teacher->id);
            $vehicle = $this->vehicle($teacher, $data);
            if ($problem = $this->problem($teacher, $start, $end, $vehicle)) {
                throw new ApiException(409, 'session_overlap', $problem);
            }
            $session = $this->save($teacher, $data, $start, $end, $vehicle);
            if ($chosen !== []) {
                $this->bookings->assign($teacher, $session, $chosen);
            }

            return $session;
        });

        return [$session->refresh(), count($chosen)];
    }

    public function finish(TrainingSession $session): void
    {
        if ($session->state() !== 'in_progress') {
            throw new ApiException(409, 'session_not_running', 'Chỉ kết thúc được ca đang diễn ra.');
        }
        $session->update(['finished_at' => now()]);
    }

    /**
     * Xe của trường giáo viên này chọn được: đang dùng, đúng hạng dạy; xe mình phụ trách đứng trước.
     *
     * @return Collection<int, TrainingVehicle>
     */
    public function vehicles(Teacher $teacher): Collection
    {
        return TrainingVehicle::query()->where('exam_school_id', $teacher->exam_school_id)->where('status', VehicleStatus::Active)
            ->when(! $teacher->isManager(), fn ($query) => $query->whereIn('license_class_code', $teacher->license_classes ?? []))
            ->orderByRaw('case when teacher_id = ? then 0 else 1 end', [$teacher->id])->orderBy('plate')->get();
    }

    /** @param  array<string, mixed>  $input */
    public function saveTemplate(Teacher $teacher, array $input, ?int $id = null): SessionTemplate
    {
        $data = $this->validate($input, ['weekday' => ['required', 'integer', 'between:1,7']] + $this->slotRules($input));
        $this->assertOrder($data);

        return DB::transaction(function () use ($teacher, $data, $id): SessionTemplate {
            Teacher::query()->lockForUpdate()->findOrFail($teacher->id);
            $vehicle = $this->vehicle($teacher, $data);
            $template = $id === null ? $teacher->sessionTemplates()->make() : $teacher->sessionTemplates()->findOrFail($id);
            $clash = $teacher->sessionTemplates()->where('weekday', $data['weekday'])->where('start', '<', $data['end'])->where('end', '>', $data['start'])
                ->when($id, fn ($query) => $query->whereKeyNot($id))->exists();
            if ($clash) {
                throw new ApiException(409, 'template_overlap', 'Bạn đã có ca mẫu khác trùng giờ trong '.mb_strtolower(SessionTemplate::WEEKDAYS[(int) $data['weekday']]).'.');
            }
            $template->fill(['training_vehicle_id' => $vehicle?->id] + $data)->save();

            return $template;
        });
    }

    /**
     * Mở ca thật từ ca mẫu, bắt đầu từ hôm nay. Ca đã mở thì bỏ qua; ca trùng giờ, ngày nghỉ, hết hạn giấy phép thì bỏ qua và báo lý do.
     *
     * @param  array<string, mixed>  $input
     * @return array{created: int, skipped: list<string>}
     */
    public function generate(Teacher $teacher, array $input): array
    {
        $weeks = (int) $this->validate($input, ['weeks' => ['required', 'integer', 'min:1', 'max:'.self::MAX_WEEKS]])['weeks'];

        return DB::transaction(function () use ($teacher, $weeks): array {
            $teacher = Teacher::query()->lockForUpdate()->findOrFail($teacher->id);
            $templates = $teacher->sessionTemplates()->get();
            if ($templates->isEmpty()) {
                throw new ApiException(409, 'no_templates', 'Bạn chưa có ca mẫu nào. Hãy thêm ca mẫu trước.');
            }
            $vehicles = TrainingVehicle::query()->whereKey($templates->pluck('training_vehicle_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $created = 0;
            $skipped = [];
            foreach (range(0, $weeks * 7 - 1) as $offset) {
                $day = today()->addDays($offset);
                foreach ($templates->where('weekday', $day->isoWeekday()) as $template) {
                    $start = Carbon::parse("{$day->toDateString()} {$template->start}");
                    $end = Carbon::parse("{$day->toDateString()} {$template->end}");
                    if ($start->isPast() || $teacher->sessions()->notCancelled()->where('starts_at', $start)->where('ends_at', $end)->exists()) {
                        continue;
                    }
                    $vehicle = $vehicles->get($template->training_vehicle_id);
                    if ($problem = $this->problem($teacher, $start, $end, $vehicle)) {
                        $skipped[] = "{$start->format('H:i d/m')}: {$problem}";

                        continue;
                    }
                    $this->save($teacher, $template->only(['type', 'content', 'location', 'capacity', 'cancel_hours']), $start, $end, $vehicle);
                    $created++;
                }
            }

            return compact('created', 'skipped');
        });
    }

    /**
     * Ca đã khai trong ngày nghỉ không tự hủy; trả về số ca đó để nhắc giáo viên.
     *
     * @param  array<string, mixed>  $input
     */
    public function addDayOff(Teacher $teacher, array $input): int
    {
        $data = $this->validate($input, ['day' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'reason' => ['nullable', 'string', 'max:200']], ['day.after_or_equal' => 'Ngày nghỉ phải từ hôm nay trở đi.']);
        if ($teacher->daysOff()->whereDate('day', $data['day'])->exists()) {
            throw new ApiException(409, 'day_off_exists', 'Bạn đã báo nghỉ ngày này rồi.');
        }
        $teacher->daysOff()->create($data);

        return $teacher->sessions()->notCancelled()->whereDate('starts_at', $data['day'])->where('starts_at', '>', now())->count();
    }

    /** Lý do không mở được ca trong khoảng giờ này; null là mở được. */
    private function problem(Teacher $teacher, CarbonInterface $start, CarbonInterface $end, ?TrainingVehicle $vehicle): ?string
    {
        return match (true) {
            $this->bookings->teacherHasOverlap($teacher, $start, $end) => 'Bạn đã có ca khác trùng khoảng giờ này.',
            $teacher->daysOff()->whereDate('day', $start)->exists() => 'Bạn đã báo nghỉ ngày '.$start->format('d/m/Y').'.',
            $teacher->teaching_permit_expires_on?->lessThan($start->copy()->startOfDay()) === true => 'Giấy phép dạy lái của bạn hết hạn ngày '.$teacher->teaching_permit_expires_on->format('d/m/Y').'. Báo giáo viên điều hành cập nhật hạn mới.',
            $vehicle === null => null,
            $vehicle->status !== VehicleStatus::Active => "Xe {$vehicle->plate} không còn sử dụng được.",
            $vehicle->sessions()->notCancelled()->overlapping($start, $end)->exists() => "Xe {$vehicle->plate} đã được dùng cho ca khác trùng giờ.",
            default => $vehicle->expiredPaperOn($start),
        };
    }

    /** @param  array<string, mixed>  $data */
    private function vehicle(Teacher $teacher, array $data): ?TrainingVehicle
    {
        if (blank($data['training_vehicle_id'] ?? null) || ! TrainingType::from($data['type'])->hasDistance()) {
            return null;
        }
        $id = (int) $data['training_vehicle_id'];
        if (! $this->vehicles($teacher)->contains('id', $id)) {
            $message = 'Xe không thuộc trường, không đúng hạng bạn dạy hoặc đang ngừng dùng.';
            throw new ApiException(422, 'validation_failed', $message, ['training_vehicle_id' => [$message]]);
        }

        // Khóa xe để hai giáo viên không cùng lấy một xe trong cùng giờ.
        return TrainingVehicle::query()->lockForUpdate()->findOrFail($id);
    }

    /** @param  array<string, mixed>  $data */
    private function save(Teacher $teacher, array $data, CarbonInterface $start, CarbonInterface $end, ?TrainingVehicle $vehicle): TrainingSession
    {
        return $teacher->sessions()->create(['starts_at' => $start, 'ends_at' => $end, 'training_vehicle_id' => $vehicle?->id]
            + Arr::only($data, ['type', 'content', 'location', 'capacity', 'cancel_hours']));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function slotRules(array $input): array
    {
        $type = is_string($input['type'] ?? null) ? TrainingType::tryFrom($input['type']) : null;

        return [
            'type' => ['required', Rule::enum(TrainingType::class)],
            'content' => ['nullable', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:200'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'capacity' => ['required', 'integer', 'min:1', 'max:'.($type ?? TrainingType::Yard)->maxSeats()],
            'cancel_hours' => ['required', 'integer', 'min:1', 'max:48'],
            'training_vehicle_id' => ['nullable', 'integer'],
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function assertOrder(array $data): void
    {
        if ($data['end'] <= $data['start']) {
            throw new ApiException(422, 'validation_failed', 'Giờ kết thúc phải sau giờ bắt đầu.', ['end' => ['Giờ kết thúc phải sau giờ bắt đầu.']]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules, array $messages = []): array
    {
        return Validator::make($input, $rules, $messages + ValidationMessages::ALL, self::ATTRIBUTES)->validate();
    }
}
