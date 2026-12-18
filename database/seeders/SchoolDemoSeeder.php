<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\LeadStatus;
use App\Enums\SchoolEventKind;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Enums\TrainingType;
use App\Models\AdminUser;
use App\Models\AppAccount;
use App\Models\Course;
use App\Models\ExamEvent;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Models\SchoolEvent;
use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Models\TrainingVehicle;
use App\Services\App\AppNotifier;
use App\Services\App\TheoryService;
use App\Services\App\TrainingRules;
use App\Support\FileUpload;
use App\Support\VietnamAddress;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Dữ liệu thử đủ mọi trạng thái cho trường test, để xem trực quan trang /giao-vien, admin và app.
 * KHÔNG nằm trong DatabaseSeeder, chỉ chạy khi gọi đích danh: php artisan db:seed --class=SchoolDemoSeeder --force
 *
 * Chỉ ghi vào trường test. Giáo viên sẵn có của trường được thêm ca, ca mẫu, ngày nghỉ, thông báo; hồ sơ của họ giữ nguyên.
 * Người tạo mới dùng số 09000001xx (giáo viên), 09000002xx (học viên), 09000003xx (khách), không phải số thật.
 * Ngày giờ tính từ lúc chạy. Đã có dữ liệu thử thì bỏ qua, không tạo lần hai.
 */
class SchoolDemoSeeder extends Seeder
{
    public const SCHOOL = 'Trường này để test';

    /** Học viên đầu tiên, dùng để nhận biết đã nạp dữ liệu. */
    public const FIRST_STUDENT_PHONE = '0900000201';

    private const NAMES = [
        'Nguyễn Minh Anh', 'Trần Quốc Huy', 'Lê Thu Trang', 'Phạm Gia Bảo', 'Hoàng Ngọc Mai', 'Vũ Đức Long', 'Đặng Thùy Linh', 'Bùi Anh Tuấn',
        'Đỗ Khánh Vy', 'Ngô Văn Nam', 'Dương Thị Hạnh', 'Lý Hoàng Phúc', 'Phan Thanh Tâm', 'Trịnh Quang Khải', 'Đinh Phương Thảo', 'Mai Xuân Trường',
        'Cao Thị Yến', 'Tạ Đình Dũng', 'Lương Bích Ngọc', 'Hồ Sỹ Nguyên', 'Nguyễn Thị Kim Oanh', 'Trần Văn Lực', 'Lê Hải Đăng', 'Phạm Thị Thu Hà',
        'Hoàng Trung Kiên', 'Vũ Thị Lan Phương', 'Đặng Tuấn Vũ', 'Bùi Thị Hiền', 'Đỗ Minh Quân', 'Ngô Thị Diễm', 'Phùng Văn Thái', 'Chu Thị Mỹ Duyên',
    ];

    private string $password;

    private ExamSchool $school;

    private Teacher $manager;

    private int $studentNumber = 0;

    /** @var list<string> file đã lưu, xóa lại khi nạp lỗi */
    private array $files = [];

    public function __construct(private TrainingRules $rules, private TheoryService $theory, private AppNotifier $notifier) {}

    public function run(): void
    {
        if (! ExamSchool::query()->where('name', self::SCHOOL)->exists()) {
            $this->call(ExamSchoolSeeder::class);
        }
        if (Student::query()->where('phone_normalized', self::FIRST_STUDENT_PHONE)->exists()) {
            $this->command?->warn('Trường test đã có dữ liệu thử, bỏ qua.');

            return;
        }

        $this->school = ExamSchool::query()->where('name', self::SCHOOL)->sole();
        $this->manager = $this->school->managers()->where('status', TeacherStatus::Approved)->orderBy('id')->first()
            ?? throw new RuntimeException('Trường test chưa có giáo viên điều hành đã duyệt. Hãy chạy ExamSchoolSeeder trước.');
        // Không đặt APP_DEMO_PASSWORD thì tài khoản mới có mật khẩu ngẫu nhiên, admin đặt lại khi cần đăng nhập.
        $demo = (string) config('admin.seed.app_demo');
        $this->password = strlen($demo) >= 8 ? $demo : Str::random(24);

        try {
            DB::transaction(fn () => $this->fill());
        } catch (Throwable $e) {
            Storage::disk(StudentDocument::DISK)->delete($this->files);
            throw $e;
        }
        $this->command?->info("Đã nạp dữ liệu thử cho {$this->school->name} (id {$this->school->id}).");
    }

    private function fill(): void
    {
        $teachers = $this->teachers();
        $vehicles = $this->vehicles($teachers);
        $courses = $this->courses();

        // Mỗi giáo viên dạy một nhóm học viên riêng để không ai bị trùng giờ.
        $moto = $this->students($courses['moto'], [1.0, null, null, null, 0.9, null, null, null]);
        $motoDone = $this->students($courses['motoDone'], [1.0, 1.0, 1.0, 1.0], 'completed');
        $car = $this->students($courses['car'], [1.0, 0.9, 0.5, null, 1.0, 0.88, 0.3, null]);
        $carDone = $this->students($courses['carDone'], [1.0, 1.0, 1.0, 1.0], 'completed');
        $truck = $this->students($courses['truck'], [0.6, 0.95, null]);
        $this->students($courses['car'], [0.4], 'paused');
        $this->students($courses['car'], [0.2], 'stopped');
        $this->students($courses['noProgram'], [null, null]);
        $this->students(null, [null]);

        $this->groups($courses, $teachers, $car, $carDone);
        $this->lessons($this->manager, $moto->slice(0, 4)->values(), $motoDone->slice(0, 2)->values(), $vehicles['motoA'], false);
        $this->lessons($teachers['moto'], $moto->slice(4, 4)->values(), $motoDone->slice(2, 2)->values(), $vehicles['motoB'], false);
        $this->lessons($teachers['manual'], $car->slice(0, 4)->values(), $carDone->slice(0, 2)->values(), $vehicles['manual'], true);
        $this->lessons($teachers['auto'], $car->slice(4, 4)->values(), $carDone->slice(2, 2)->values(), $vehicles['auto'], true);
        $this->expiredTeacher($teachers['expired'], $truck);
        $this->weekly([[$this->manager, $vehicles['motoA']], [$teachers['moto'], $vehicles['motoB']], [$teachers['manual'], $vehicles['manual']]]);

        $this->exams($teachers['manual'], $motoDone, $car, $carDone);
        $this->schoolEvents($moto, $car, $carDone);
        $this->mockExams($car);
        $this->notifications($moto, $car, $teachers);
        $this->leads($car[0]);
        foreach ([[14, ['A1', 'B1']], [28, ['B', 'C1']], [45, ['B']]] as [$days, $classes]) {
            ExamSchedule::create(['exam_school_id' => $this->school->id, 'date' => today()->addDays($days), 'license_classes' => $classes]);
        }
    }

    /** @return array<string, Teacher> đủ trạng thái hồ sơ và giấy phép dạy lái */
    private function teachers(): array
    {
        $existing = Teacher::query()->where('exam_school_id', $this->school->id)->where('position', TeacherPosition::Instructor)
            ->where('status', TeacherStatus::Approved)->orderBy('id')->first();
        $approved = ['status' => TeacherStatus::Approved, 'approved_at' => now()->subMonths(4), 'reviewed_by_teacher_id' => $this->manager->id];
        $permit = fn (string $no, int $days): array => ['teaching_permit_no' => $no, 'teaching_permit_expires_on' => today()->addDays($days)];

        $teachers = [
            'manual' => $this->teacher('Nguyễn Đức Thắng', 101, ['B', 'C1'], ['vehicle_plate' => '30A-000.11', 'vehicle_type' => 'Toyota Vios số sàn'] + $permit('GPDL-0101', 400) + $approved),
            'auto' => $this->teacher('Phạm Thị Hồng Nhung', 102, ['B'], ['vehicle_plate' => '30A-000.12', 'vehicle_type' => 'Hyundai Accent số tự động'] + $permit('GPDL-0102', 20) + $approved),
            'expired' => $this->teacher('Lê Quốc Bảo', 103, ['C1', 'C'], ['vehicle_plate' => '30A-000.13', 'vehicle_type' => 'Isuzu QKR'] + $permit('GPDL-0103', -10) + $approved),
        ];
        $this->teacher('Hoàng Minh Tuấn', 104, ['B'], ['status' => TeacherStatus::Pending]);
        $this->teacher('Đỗ Thị Lan', 105, ['A1', 'B1'], ['status' => TeacherStatus::Pending]);
        $this->teacher('Vũ Văn Hải', 106, ['B'], ['status' => TeacherStatus::Rejected, 'status_note' => 'Ảnh giấy phép dạy lái không đọc được, cần gửi lại.', 'reviewed_by_teacher_id' => $this->manager->id]);
        $teachers['moto'] = $existing ?? $this->teacher('Trần Văn Khoa', 107, ['A1', 'B1'], $permit('GPDL-0107', 300) + $approved);

        return $teachers;
    }

    /**
     * @param  list<string>  $classes
     * @param  array<string, mixed>  $attributes
     */
    private function teacher(string $name, int $number, array $classes, array $attributes): Teacher
    {
        $teacher = Teacher::create(['exam_school_id' => $this->school->id, 'position' => TeacherPosition::Instructor, 'name' => $name, 'phone' => "0900000{$number}", 'license_classes' => $classes, 'training_ground' => 'Sân tập Cầu Giấy'] + $attributes);
        AppAccount::create(['role' => AppAccount::TEACHER, 'teacher_id' => $teacher->id, 'phone' => $teacher->phone, 'password' => $this->password]);

        return $teacher;
    }

    /**
     * @param  array<string, Teacher>  $teachers
     * @return array<string, TrainingVehicle>
     */
    private function vehicles(array $teachers): array
    {
        $rows = [
            'motoA' => ['29X1-000.01', 'Honda Wave Alpha', 'A1', 'manual', 'active', $this->manager, 300, 200],
            'motoB' => ['29X1-000.02', 'Honda Future', 'A1', 'manual', 'active', $teachers['moto'], 300, 200],
            'manual' => ['30A-000.11', 'Toyota Vios', 'B', 'manual', 'active', $teachers['manual'], 365, 180],
            'auto' => ['30A-000.12', 'Hyundai Accent', 'B', 'automatic', 'active', $teachers['auto'], 200, 15],
            'expired' => ['30A-000.13', 'Isuzu QKR', 'C1', 'manual', 'active', $teachers['expired'], -12, 90],
            'maintenance' => ['30A-000.14', 'Kia Morning', 'B', 'automatic', 'maintenance', null, 120, 100],
            'retired' => ['30A-000.15', 'Daewoo Lanos', 'B', 'manual', 'retired', null, -200, -150],
            'undeclared' => ['30A-000.16', 'Mazda 2', 'B', 'automatic', 'active', null, null, null],
        ];

        return array_map(fn (array $row): TrainingVehicle => $this->school->vehicles()->create([
            'plate' => $row[0], 'name' => $row[1], 'license_class_code' => $row[2], 'transmission' => $row[3], 'status' => $row[4], 'teacher_id' => $row[5]?->id,
            'permit_no' => $row[6] === null ? null : 'GPXTL-'.substr($row[0], -2), 'permit_expires_on' => $row[6] === null ? null : today()->addDays($row[6]),
            'inspection_expires_on' => $row[7] === null ? null : today()->addDays($row[7]),
            'note' => ['maintenance' => 'Thay côn và má phanh, dự kiến xong cuối tuần.', 'retired' => 'Hết niên hạn, không dùng để tập lái.'][$row[4]] ?? null,
        ]), $rows);
    }

    /** @return array<string, TrainingCourse> đủ năm trạng thái khóa, thêm một khóa chưa chọn hạng đào tạo */
    private function courses(): array
    {
        return [
            'moto' => $this->course(1, 'A1 cuối tháng', 'A1', 'A1', 'studying', -8, 1),
            'motoDone' => $this->course(2, 'A1 tháng trước', 'A1', 'A1', 'finished', -45, -36),
            'car' => $this->course(3, 'B số sàn đang học', 'B', 'B-MT', 'studying', -55, 30),
            'carDone' => $this->course(4, 'B số sàn đã bế giảng', 'B', 'B-MT', 'finished', -135, -47),
            'truck' => $this->course(5, 'C1 đang học', 'C1', 'C1', 'studying', -40, 45),
            'upcoming' => $this->course(6, 'B số tự động sắp khai giảng', 'B', 'B-AT', 'upcoming', 12, 97),
            'draft' => $this->course(7, 'C1 đang soạn', 'C1', 'C1', 'draft', 40, 125),
            'cancelled' => $this->course(8, 'B1 đã hủy', 'B1', 'B1', 'cancelled', -5, 4, ['note' => 'Không đủ học viên để mở khóa.']),
            'noProgram' => $this->course(9, 'B chưa chọn hạng đào tạo', 'B', null, 'studying', -6, 80),
        ];
    }

    /** @param  array<string, mixed>  $more */
    private function course(int $number, string $name, string $class, ?string $program, string $status, int $from, int $to, array $more = []): TrainingCourse
    {
        $start = CarbonImmutable::today()->addDays($from);
        $end = CarbonImmutable::today()->addDays($to);
        $car = ! in_array($class, ['A1', 'B1'], true);
        $draft = $status === 'draft';

        return $this->school->trainingCourses()->create($more + [
            'license_class_code' => $class, 'program' => $program, 'name' => "Khóa {$name}", 'status' => $status,
            'code' => sprintf('%05dK%s9%03d', $this->school->id, $start->format('y'), $number),
            'starts_on' => $start, 'ends_on' => $end, 'class_theory_students' => 20, 'remote_theory_students' => $car ? 10 : 0,
            'report_no' => $draft ? null : "{$number}/BC-TEST", 'reported_on' => $draft ? null : $start->subDays(7),
            'decision_no' => $draft ? null : "{$number}/QĐ-TEST", 'decided_on' => $draft ? null : $start->subDays(3),
            'basic_yard_on' => $car ? $start->addDays(15) : null, 'dat_starts_on' => $car ? $start->addDays(30) : null,
            'figure_yard_on' => $car ? $start->addDays(60) : null, 'theory_test_on' => $end->subDays(2), 'practice_test_on' => $end->subDay(),
            'exam_expected_on' => $end->addDays(12), 'course_teachers' => 3, 'teachers_in_use' => 3, 'course_vehicles' => 4, 'vehicles_in_use' => 3,
            'is_open' => in_array($status, ['upcoming', 'studying'], true), 'created_by_teacher_id' => $this->manager->id,
        ]);
    }

    /**
     * @param  list<float|null>  $official  mỗi phần tử là một học viên: phần đã đạt theo số chính thức, null là chưa có số chính thức
     * @return Collection<int, Student>
     */
    private function students(?TrainingCourse $course, array $official, string $status = 'studying'): Collection
    {
        return collect($official)->map(function (?float $share) use ($course, $status): Student {
            $number = $this->studentNumber++;
            $class = $course?->license_class_code ?? 'B';
            $student = Student::create([
                'name' => self::NAMES[$number], 'phone' => sprintf('0900000%03d', 201 + $number), 'birth_date' => today()->subYears(19 + $number)->subDays($number * 11),
                'license_interest' => "Hạng {$class}", 'province_code' => '11', 'province' => VietnamAddress::provinceName('11'),
                'ward_id' => '14859', 'ward_name' => VietnamAddress::wardName('14859'), 'address_detail' => 'Số '.(10 + $number).' đường Cầu Giấy',
            ]);
            $snapshot = $course?->program ? $this->rules->snapshotFor($course->program, $course, null) : [];
            $student->enrollment()->create($snapshot + [
                'exam_school_id' => $this->school->id, 'license_class_code' => $class, 'training_course_id' => $course?->id, 'course_code' => $course?->code,
                'status' => $status, 'session_quota' => $class === 'A1' ? 10 : 40, 'completed_at' => $status === 'completed' ? $course?->ends_on?->copy()->addDay() : null,
            ] + ($share === null ? [] : [
                'official' => collect($snapshot['requirements'])->whereNotNull('target')
                    ->mapWithKeys(fn (array $row): array => [$row['key'] => round($row['target'] * ($row['ratio'] ?? 100) / 100 * $share, 1)])->all(),
                'official_checked_on' => today()->subDay(), 'official_source' => 'Báo cáo DAT của trường (dữ liệu thử)',
            ]));
            // Cứ bốn người thì một người chưa từng đăng nhập; riêng người ngừng học bị khóa tài khoản.
            AppAccount::create(['role' => AppAccount::STUDENT, 'student_id' => $student->id, 'phone' => $student->phone, 'password' => $this->password, 'is_active' => $status !== 'stopped', 'last_login_at' => $number % 4 === 3 ? null : now()->subHours($number + 1)]);
            $this->tuition($student, $class, $status === 'completed' || $share === 1.0 ? 0 : $number % 5);
            $this->documents($student, $status === 'completed' ? 0 : $number % 4);

            return $student;
        });
    }

    /** Kiểu học phí: 0 đóng đủ, 1 còn đợt sau, 2 quá hạn, 3 có giảm giá và bút toán điều chỉnh, 4 chưa lập. */
    private function tuition(Student $student, string $class, int $kind): void
    {
        if ($kind === 4) {
            return;
        }
        $course = Course::query()->where('slug', ['A1' => 'hang-a1', 'B' => 'hang-b'][$class] ?? '')->with('packages')->first();
        $package = $course?->packages->first();
        $amount = $package?->amount ?? ($class === 'A1' ? 2_000_000 : 18_000_000);
        $discount = $kind === 3 ? intdiv($amount, 10) : 0;
        $total = $amount - $discount;
        $first = intdiv($total, 2);

        $student->charges()->create(['course_package_id' => $package?->id, 'name' => $package ? "{$course->name} · {$package->name}" : "Học phí hạng {$class}", 'amount' => $amount]);
        if ($discount > 0) {
            $student->charges()->create(['name' => 'Giảm giá: đăng ký theo nhóm', 'amount' => -$discount]);
        }
        $student->installments()->createMany([
            ['name' => 'Đợt 1', 'amount' => $first, 'due_date' => today()->subDays(40)],
            ['name' => 'Đợt 2', 'amount' => $total - $first, 'due_date' => today()->addDays($kind === 2 ? -6 : 20)],
        ]);
        $student->payments()->create(['amount' => $first, 'paid_at' => today()->subDays(41), 'method' => 'transfer', 'note' => 'Thu khi lập học phí']);
        if ($kind === 0) {
            $student->payments()->create(['amount' => $total - $first, 'paid_at' => today()->subDays(9), 'method' => 'cash']);
        }
        if ($kind === 3) {
            $student->payments()->createMany([
                ['amount' => 1_000_000, 'paid_at' => today()->subDays(5), 'method' => 'cash', 'note' => 'Ghi nhầm học viên'],
                ['amount' => -1_000_000, 'paid_at' => today()->subDays(4), 'method' => 'adjustment', 'note' => 'Điều chỉnh khoản ghi nhầm ngày '.today()->subDays(5)->format('d/m/Y')],
            ]);
        }
    }

    /** Bộ giấy tờ: 0 đã nộp đủ, 1 đang chờ xác nhận, 2 phải nộp lại, 3 chưa nộp gì. */
    private function documents(Student $student, int $kind): void
    {
        $sets = [
            ['id_card' => 'approved', 'photo' => 'approved', 'health' => 'approved'],
            ['id_card' => 'approved', 'photo' => 'pending', 'health' => 'pending'],
            ['id_card' => 'rejected', 'photo' => 'approved'],
            [],
        ];
        foreach ($sets[$kind] as $type => $status) {
            $image = new UploadedFile(public_path('images/logo-ami.png'), 'mau.png', 'image/png', null, true);
            $this->files[] = $file = FileUpload::store($image, "student-documents/{$student->id}", StudentDocument::DISK);
            $student->documents()->create([
                'type' => $type, 'file' => $file, 'status' => $status, 'review_note' => $status === 'rejected' ? 'Ảnh mờ, không đọc được số.' : null,
                'expires_at' => $type === 'health' ? today()->addDays(25) : null,
            ]);
        }
    }

    /**
     * @param  array<string, TrainingCourse>  $courses
     * @param  array<string, Teacher>  $teachers
     * @param  Collection<int, Student>  $car
     * @param  Collection<int, Student>  $carDone
     */
    private function groups(array $courses, array $teachers, Collection $car, Collection $carDone): void
    {
        $first = $courses['car']->groups()->create(['name' => 'Lớp B-01', 'teacher_id' => $teachers['manual']->id, 'note' => 'Học sáng các ngày trong tuần.']);
        $second = $courses['car']->groups()->create(['name' => 'Lớp B-02', 'teacher_id' => $teachers['auto']->id]);
        $courses['car']->groups()->create(['name' => 'Lớp B-03', 'note' => 'Chưa có giáo viên phụ trách và học viên.']);
        $old = $courses['carDone']->groups()->create(['name' => 'Lớp B-01', 'teacher_id' => $teachers['manual']->id]);
        $courses['moto']->groups()->create(['name' => 'Lớp A1 cuối tuần', 'teacher_id' => $teachers['moto']->id]);

        // Người cuối của khóa đang học để ngoài lớp.
        $car->slice(0, 7)->each(fn (Student $student, int $i) => $student->enrollment->update(['training_group_id' => $i < 4 ? $first->id : $second->id]));
        $carDone->each(fn (Student $student) => $student->enrollment->update(['training_group_id' => $old->id]));
    }

    /**
     * Ca của một giáo viên: đã dạy, đã hủy, đang diễn ra và sắp tới, đủ trạng thái lượt đặt, kết quả và đánh giá.
     *
     * @param  Collection<int, Student>  $pool  bốn học viên đang học
     * @param  Collection<int, Student>  $old  hai học viên khóa đã kết thúc
     */
    private function lessons(Teacher $teacher, Collection $pool, Collection $old, TrainingVehicle $vehicle, bool $car): void
    {
        $yard = TrainingType::Yard;
        $theory = TrainingType::Theory;
        $road = $car ? TrainingType::Road : $yard;
        $cabin = $car ? TrainingType::Cabin : $yard;
        $past = $car ? -60 : -40;
        $make = fn (int $day, int $hour, TrainingType $type, int $capacity = 1, int $hours = 2): TrainingSession => $this->session($teacher, $vehicle, $day, $hour, $type, $capacity, $hours);

        $this->taught($make($past, 8, $yard), $old[0], 5, 'Dạy kỹ, dễ hiểu.');
        $this->taught($make($past + 2, 8, $road), $old[1], 4, 'Đúng giờ, xe sạch.');
        $this->taught($make(-7, 8, $yard), $pool[0], 5, 'Hướng dẫn rất dễ nhớ.');
        $this->taught($make(-6, 8, $road), $pool[1], 3, 'Ca học hơi ngắn.', ['report_reason' => 'Học viên đánh giá nhầm buổi khác.', 'reported_at' => now()->subDays(4)]);
        $this->taught($make(-5, 8, $yard), $pool[2], 2, 'Nội dung không phù hợp.', ['is_hidden' => true, 'moderation_note' => 'Ẩn nhận xét, vẫn tính điểm.']);
        $this->taught($make(-5, 10, $cabin), $pool[3], 1, 'Chấm nhầm giáo viên.', ['is_excluded' => true, 'moderation_note' => 'Đã xác minh chấm nhầm, không tính điểm.', 'report_reason' => 'Học viên không học ca này của tôi.', 'reported_at' => now()->subDays(3)]);

        // Một ca có người vắng và một kết quả đã sửa.
        $mixed = $make(-4, 8, $yard, 2);
        $this->book($mixed, $pool[0], BookingStatus::Absent)->results()->create(['version' => 1, 'present' => false, 'comment' => 'Vắng không báo trước.']);
        $edited = $this->taught($mixed, $pool[1], 5, 'Rất hài lòng.');
        $edited->results()->create(['version' => 2, 'present' => true, 'hours' => 2, 'km' => 18, 'comment' => 'Đề-pa ổn, cần giữ ga đều hơn.', 'edit_reason' => 'Ghi nhầm số km.']);
        $this->taught($make(-3, 8, $road), $pool[2], null, null);

        // Cả nhóm học lý thuyết, một người vắng buổi cuối.
        foreach ([-7, -6, -5] as $day) {
            $class = $make($day, 14, $theory, 30, 3);
            foreach ($pool as $i => $student) {
                if ($day === -5 && $i === 3) {
                    $this->book($class, $student, BookingStatus::Absent)->results()->create(['version' => 1, 'present' => false]);
                } else {
                    $this->taught($class, $student, null, null);
                }
            }
        }

        $cancelled = $make(-2, 8, $yard);
        $cancelled->update(['finished_at' => null, 'cancelled_at' => $cancelled->starts_at->copy()->subHours(5)]);
        $this->book($cancelled, $pool[0], BookingStatus::TeacherCancelled, 'Xe hỏng đột xuất.');

        // Đã dạy nhưng chưa ghi kết quả.
        $waiting = $make(-1, 8, $road, 2);
        $waiting->update(['finished_at' => null]);
        $this->book($waiting, $pool[1], BookingStatus::Confirmed);
        $this->book($waiting, $pool[3], BookingStatus::StudentCancelled, 'Bận việc gia đình.');

        $this->running($teacher, $vehicle, $pool[0]);

        $open = $make(1, 8, $yard, 3);
        $this->book($open, $pool[1], BookingStatus::Confirmed);
        $this->book($open, $pool[2], BookingStatus::Pending);
        $this->book($make(2, 8, $road), $pool[3], BookingStatus::Confirmed);
        $make(3, 8, $cabin, 2);
        $lecture = $make(4, 14, $theory, 30, 3);
        $pool->each(fn (Student $student, int $i) => $this->book($lecture, $student, $i === 3 ? BookingStatus::Pending : BookingStatus::Confirmed));
        $later = $make(5, 8, $yard);
        $later->update(['cancelled_at' => now()->subHour()]);
        $this->book($later, $pool[0], BookingStatus::TeacherCancelled, 'Trường bảo trì sân tập.');
        foreach ([1, 2, 3, 5, 6] as $day) {
            $make($day, 15, $day % 2 ? $road : $yard, 2);
        }
    }

    /** Ca đang diễn ra lúc nạp dữ liệu; bỏ qua khi giáo viên đang có ca trùng giờ. */
    private function running(Teacher $teacher, TrainingVehicle $vehicle, Student $student): void
    {
        $start = CarbonImmutable::now()->startOfHour();
        $end = $start->addHours(2);
        if (! $teacher->sessions()->notCancelled()->overlapping($start, $end)->exists()) {
            $session = $teacher->sessions()->create($this->details(TrainingType::Yard, $vehicle) + ['starts_at' => $start, 'ends_at' => $end, 'capacity' => 1]);
            $this->book($session, $student, BookingStatus::Confirmed);
        }
    }

    /** Chọn giờ còn trống, ưu tiên giờ mong muốn, để không trùng ca giáo viên đã khai. */
    private function session(Teacher $teacher, TrainingVehicle $vehicle, int $day, int $hour, TrainingType $type, int $capacity, int $hours): TrainingSession
    {
        foreach ([$hour, 8, 10, 13, 15, 17, 19] as $try) {
            $start = CarbonImmutable::today()->addDays($day)->setTime($try, 0);
            $end = $start->addHours($hours);
            if (! $teacher->sessions()->notCancelled()->overlapping($start, $end)->exists()) {
                return $teacher->sessions()->create($this->details($type, $vehicle) + ['starts_at' => $start, 'ends_at' => $end, 'capacity' => $capacity, 'finished_at' => $day < 0 ? $end : null]);
            }
        }

        throw new RuntimeException("{$teacher->name} không còn giờ trống ngày ".CarbonImmutable::today()->addDays($day)->format('d/m/Y').'.');
    }

    /** @return array<string, mixed> */
    private function details(TrainingType $type, ?TrainingVehicle $vehicle): array
    {
        return ['type' => $type, 'training_vehicle_id' => $type->hasDistance() ? $vehicle?->id : null] + match ($type) {
            TrainingType::Yard => ['content' => 'Bài tập trong sân', 'location' => 'Sân tập Cầu Giấy'],
            TrainingType::Road => ['content' => 'Đường trường tuyến Cầu Giấy - Nhổn', 'location' => 'Cổng trường, 235 Cầu Giấy'],
            TrainingType::Cabin => ['content' => 'Xử lý tình huống trên cabin', 'location' => 'Phòng cabin tầng 1'],
            TrainingType::Theory => ['content' => 'Luật giao thông và biển báo', 'location' => 'Phòng A01'],
        };
    }

    private function book(TrainingSession $session, Student $student, BookingStatus $status, ?string $note = null): SessionBooking
    {
        return $session->bookings()->create(['student_id' => $student->id, 'status' => $status, 'status_note' => $note]);
    }

    /**
     * Lượt đã học có kết quả, kèm đánh giá nếu có số sao.
     *
     * @param  array<string, mixed>  $moderation
     */
    private function taught(TrainingSession $session, Student $student, ?int $stars, ?string $comment, array $moderation = []): SessionBooking
    {
        $booking = $this->book($session, $student, BookingStatus::Completed);
        $km = match ($session->type) {
            TrainingType::Road => 70,
            TrainingType::Yard => 16,
            default => null,
        };
        $booking->results()->create(['version' => 1, 'present' => true, 'hours' => $session->hours(), 'km' => $km, 'comment' => $km ? 'Giữ tốc độ đều, cần nhìn gương sớm hơn.' : null]);
        if ($stars !== null) {
            $review = $booking->review()->make($moderation + ['teacher_id' => $session->teacher_id, 'stars' => $stars, 'criteria' => ['on_time' => max(3, $stars), 'clarity' => $stars, 'attitude' => min(5, $stars + 1), 'safety' => max(4, $stars)], 'comment' => $comment]);
            $review->created_at = $session->ends_at->copy()->addHours(3);
            $review->save();
        }

        return $booking;
    }

    /**
     * Giáo viên hết hạn giấy phép: chỉ còn ca đã dạy trước ngày hết hạn.
     *
     * @param  Collection<int, Student>  $students
     */
    private function expiredTeacher(Teacher $teacher, Collection $students): void
    {
        foreach ([[-25, TrainingType::Yard, 4], [-22, TrainingType::Road, 5], [-18, TrainingType::Cabin, null]] as $i => [$day, $type, $stars]) {
            $start = CarbonImmutable::today()->addDays($day)->setTime(8, 0);
            $session = $teacher->sessions()->create($this->details($type, null) + ['starts_at' => $start, 'ends_at' => $start->addHours(2), 'capacity' => 1, 'finished_at' => $start->addHours(2)]);
            $this->taught($session, $students[$i], $stars, null);
        }
    }

    /** @param  list<array{Teacher, TrainingVehicle}>  $owners */
    private function weekly(array $owners): void
    {
        foreach ($owners as [$teacher, $vehicle]) {
            foreach ([[1, '07:00', '09:00', TrainingType::Yard, 2], [3, '17:30', '19:30', TrainingType::Yard, 1], [6, '08:00', '11:00', TrainingType::Theory, 30]] as [$weekday, $start, $end, $type, $capacity]) {
                $teacher->sessionTemplates()->create($this->details($type, $vehicle) + ['weekday' => $weekday, 'start' => $start, 'end' => $end, 'capacity' => $capacity, 'cancel_hours' => 12]);
            }
            foreach ([[-12, 'Nghỉ ốm'], [9, 'Việc gia đình'], [16, null]] as [$day, $reason]) {
                $date = today()->addDays($day);
                if (! $teacher->daysOff()->whereDate('day', $date)->exists()) {
                    $teacher->daysOff()->create(['day' => $date, 'reason' => $reason]);
                }
            }
        }
    }

    /**
     * Kỳ sát hạch: chờ duyệt, đã duyệt, chờ kết quả, đã thi, đã hủy.
     *
     * @param  Collection<int, Student>  $motoDone
     * @param  Collection<int, Student>  $car
     * @param  Collection<int, Student>  $carDone
     */
    private function exams(Teacher $teacher, Collection $motoDone, Collection $car, Collection $carDone): void
    {
        $event = fn (string $name, string $class, int $day, string $status, ?Teacher $creator = null, ?string $note = null): ExamEvent => ExamEvent::create([
            'exam_school_id' => $this->school->id, 'name' => $name, 'license_class_code' => $class, 'starts_at' => today()->addDays($day)->setTime(7, 30),
            'location' => $this->school->name, 'status' => $status, 'status_note' => $note, 'created_by_teacher_id' => $creator?->id,
        ]);
        $passed = ['theory' => 'passed', 'yard' => 'passed', 'road' => 'passed'];

        $done = $event('Sát hạch hạng B đợt 1', 'B', -20, 'finished');
        foreach ([$passed, ['theory' => 'passed', 'yard' => 'failed'], ['theory' => 'failed'], $passed] as $i => $results) {
            $done->registrations()->create(['student_id' => $carDone[$i]->id, 'results' => $results]);
        }
        $doneMoto = $event('Sát hạch hạng A1 tháng trước', 'A1', -25, 'finished', $this->manager);
        $doneMoto->registrations()->create(['student_id' => $motoDone[0]->id, 'results' => $passed]);
        $doneMoto->registrations()->create(['student_id' => $motoDone[1]->id, 'results' => ['theory' => 'passed', 'yard' => 'failed']]);

        $waiting = $event('Sát hạch hạng A1 chờ kết quả', 'A1', -1, 'approved', $this->manager);
        $waiting->registrations()->create(['student_id' => $motoDone[2]->id, 'results' => ['theory' => 'passed']]);
        $waiting->registrations()->create(['student_id' => $motoDone[3]->id]);

        $approved = $event('Sát hạch hạng B đợt 2', 'B', 12, 'approved', $teacher);
        $approved->registrations()->create(['student_id' => $car[0]->id]);
        $approved->registrations()->create(['student_id' => $car[4]->id]);
        $event('Sát hạch hạng B thi lại', 'B', 25, 'pending', $teacher)->registrations()->create(['student_id' => $carDone[1]->id]);
        $event('Sát hạch hạng A1 tháng tới', 'A1', 18, 'pending', $this->manager);
        $event('Sát hạch hạng B đã hủy', 'B', 6, 'cancelled', $this->manager, 'Sân sát hạch bảo trì, dời sang đợt sau.');
    }

    /**
     * Chạy chip và thi tốt nghiệp, mỗi loại đủ bốn trạng thái.
     *
     * @param  Collection<int, Student>  $moto
     * @param  Collection<int, Student>  $car
     * @param  Collection<int, Student>  $carDone
     */
    private function schoolEvents(Collection $moto, Collection $car, Collection $carDone): void
    {
        $finished = fn (int $day): array => ['finished_at' => today()->addDays($day)->setTime(21, 0)];

        $this->event(SchoolEventKind::Chip, 'Chạy chip khóa B đợt 1', 'B', -10, $car->slice(0, 4), ['present', 'present', 'absent', 'present'], $finished(-10));
        $this->event(SchoolEventKind::Chip, 'Chạy chip khóa B đợt 2', 'B', -1, $car->slice(4, 4), ['present']);
        $this->event(SchoolEventKind::Chip, 'Chạy chip khóa B đợt 3', 'B', 8, $car->slice(2, 4), []);
        $this->event(SchoolEventKind::Chip, 'Chạy chip khóa C1', 'C1', 4, collect(), [], ['cancelled_at' => now()->subDay(), 'cancel_reason' => 'Thiết bị chip đang sửa.']);

        $this->event(SchoolEventKind::Graduation, 'Thi tốt nghiệp khóa B', 'B', -52, $carDone, ['passed', 'passed', 'failed', 'absent'], $finished(-52))
            ->entries()->where('student_id', $carDone[1]->id)->sole()->update(['edit_reason' => 'Nhập nhầm kết quả của người khác.']);
        $this->event(SchoolEventKind::Graduation, 'Thi tốt nghiệp khóa B, thi lại', 'B', -48, $carDone->slice(2, 2), ['passed', 'passed'], $finished(-48));
        $this->event(SchoolEventKind::Graduation, 'Thi tốt nghiệp khóa A1', 'A1', -1, $moto->slice(0, 3), ['passed']);
        $this->event(SchoolEventKind::Graduation, 'Thi tốt nghiệp khóa B đang học', 'B', 28, $car->slice(0, 5), []);
        $this->event(SchoolEventKind::Graduation, 'Thi tốt nghiệp khóa C1', 'C1', 20, collect(), [], ['cancelled_at' => now()->subDays(2), 'cancel_reason' => 'Gộp vào đợt sau vì ít học viên.']);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  list<string>  $results  theo thứ tự học viên, thiếu là chưa ghi
     * @param  array<string, mixed>  $more
     */
    private function event(SchoolEventKind $kind, string $name, string $class, int $day, Collection $students, array $results, array $more = []): SchoolEvent
    {
        $start = CarbonImmutable::today()->addDays($day)->setTime(18, 0);
        $event = SchoolEvent::create($more + [
            'exam_school_id' => $this->school->id, 'created_by_teacher_id' => $this->manager->id, 'kind' => $kind, 'name' => $name, 'license_class_code' => $class,
            'starts_at' => $start, 'ends_at' => $start->addHours(3), 'location' => 'Sân tập Cầu Giấy', 'capacity' => 20, 'vehicle_count' => 3,
        ]);
        foreach ($students->values() as $i => $student) {
            $event->entries()->create(['student_id' => $student->id, 'result' => $results[$i] ?? null]);
        }

        return $event;
    }

    /**
     * Thi thử: đỗ, thiếu điểm, sai câu điểm liệt, đang làm dở. Cần bộ câu hỏi của QuestionSeeder.
     *
     * @param  Collection<int, Student>  $students
     */
    private function mockExams(Collection $students): void
    {
        if (! Question::query()->exists()) {
            $this->command?->warn('Chưa có bộ câu hỏi, bỏ qua phần thi thử.');

            return;
        }
        $set = QuestionSet::query()->where('code', $this->theory->licenseClass($students[0])->question_set_code)->sole();
        foreach (['passed', 'low', 'critical'] as $i => $outcome) {
            $exam = $this->theory->start($students[$i]);
            $questions = $set->questions()->whereIn('questions.number', $exam->questions)->get();
            [$critical, $normal] = $questions->partition(fn (Question $question): bool => (bool) $question->pivot->is_critical);
            $wrong = match ($outcome) {
                'low' => $normal->take($exam->total - $exam->pass_score + 2),
                'critical' => $critical->take(1),
                default => collect(),
            };
            $answers = $questions->mapWithKeys(fn (Question $question): array => [
                $question->number => $wrong->contains('number', $question->number) ? ($question->correct_index === 0 ? 1 : 0) : $question->correct_index,
            ]);
            $this->backdate($this->theory->submit($exam, $students[$i], $answers->all()), CarbonImmutable::now()->subDays(3 - $i));
        }
        $this->theory->start($students[4]);
    }

    private function backdate(MockExam $exam, DateTimeInterface $time): void
    {
        $exam->forceFill(['submitted_at' => $time, 'created_at' => CarbonImmutable::instance($time)->subMinutes(15)])->save();
    }

    /**
     * @param  Collection<int, Student>  $moto
     * @param  Collection<int, Student>  $car
     * @param  array<string, Teacher>  $teachers
     */
    private function notifications(Collection $moto, Collection $car, array $teachers): void
    {
        foreach ([$this->manager, $teachers['moto'], $teachers['manual'], $teachers['auto']] as $teacher) {
            $session = $teacher->sessions()->notCancelled()->where('starts_at', '>', now())->orderBy('starts_at')->firstOrFail();
            $this->notifier->send($teacher, 'Có lượt đặt mới', "Học viên vừa đặt ca {$session->timeLabel()}.", "sessions/{$session->id}");
            $this->notifier->send($teacher, 'Nhắc ghi kết quả', 'Bạn còn ca đã dạy chưa ghi kết quả.');
            $teacher->account?->notifications()->latest('id')->first()?->update(['read_at' => now()->subHours(2)]);
        }
        foreach ($moto->concat($car) as $student) {
            $booking = $student->bookings()->latest('id')->first();
            $this->notifier->send($student, 'Nhắc lịch học', 'Bạn có buổi học sắp tới, hãy đến trước 10 phút.', $booking ? "bookings/{$booking->id}" : null);
            $this->notifier->send($student, 'Chào mừng bạn đến với AMI', 'Xem lịch khóa học và bắt đầu ôn câu hỏi ngay trong app.');
            $student->account?->notifications()->latest('id')->first()?->update(['read_at' => now()->subDay()]);
        }
    }

    /** Khách quan tâm trường test, đủ năm trạng thái tư vấn. */
    private function leads(Student $converted): void
    {
        $admin = AdminUser::query()->orderBy('id')->first();
        $rows = [
            ['Khuất Thị Thanh', LeadStatus::New, 'contact', [], 'created', 'Gửi yêu cầu từ trang liên hệ.'],
            ['Nghiêm Văn Toàn', LeadStatus::Consulting, 'app', [], 'note', 'Đã gọi, khách hỏi thêm về lịch học buổi tối.'],
            ['Kiều Minh Đức', LeadStatus::Appointment, 'register', ['appointment_at' => now()->addDays(2)->setTime(9, 0)], 'appointment', 'Hẹn đến trường xem sân tập.'],
            [$converted->name, LeadStatus::Won, 'manual', ['phone' => $converted->phone], 'converted', 'Đã tạo hồ sơ học viên.'],
            ['Quách Thị Ngân', LeadStatus::Lost, 'web', ['lost_reason' => 'Nhà xa trường, chọn nơi khác.'], 'status', 'Chuyển sang Thất bại.'],
        ];
        foreach ($rows as $i => [$name, $status, $source, $more, $type, $body]) {
            $lead = Lead::create($more + [
                'name' => $name, 'phone' => sprintf('0900000%03d', 301 + $i), 'interest' => 'Hạng B', 'course' => 'hang-b', 'exam_school_id' => $this->school->id,
                'source' => $source, 'status' => $status, 'assigned_admin_id' => $status === LeadStatus::New ? null : $admin?->id, 'note' => 'Dữ liệu thử',
                'province_code' => '11', 'province' => VietnamAddress::provinceName('11'),
            ]);
            $lead->activities()->create(['type' => $type, 'body' => $body, 'admin_user_id' => $admin?->id]);
            if ($status === LeadStatus::Won) {
                $converted->update(['lead_id' => $lead->id]);
            }
        }
    }
}
