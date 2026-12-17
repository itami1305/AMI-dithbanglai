<?php

namespace Database\Seeders;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Enums\TrainingType;
use App\Models\AppAccount;
use App\Models\ExamEvent;
use App\Models\ExamSchool;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Services\App\TrainingRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dữ liệu mẫu để chạy thử app di động. KHÔNG nằm trong DatabaseSeeder, chỉ chạy khi gọi đích danh:
 * APP_DEMO_PASSWORD=... php artisan db:seed --class=AppDemoSeeder
 */
class AppDemoSeeder extends Seeder
{
    public const STUDENT_PHONE = '0900000001';

    public const TEACHER_PHONE = '0900000002';

    public const MANAGER_PHONE = '0900000004';

    public function run(): void
    {
        $password = (string) config('admin.seed.app_demo');
        if (strlen($password) < 8) {
            throw new RuntimeException('Cần đặt APP_DEMO_PASSWORD (ít nhất 8 ký tự) trong .env trước khi tạo dữ liệu mẫu cho app.');
        }
        if (AppAccount::query()->whereIn('phone', [self::STUDENT_PHONE, self::TEACHER_PHONE, self::MANAGER_PHONE])->exists()) {
            $this->command?->warn('Đã có tài khoản mẫu của app, bỏ qua.');

            return;
        }

        DB::transaction(function () use ($password): void {
            $school = ExamSchool::query()->where('status', SchoolStatus::Active)->first()
                ?? ExamSchool::create(['code' => 'DEMO1', 'name' => 'Trường lái xe mẫu', 'type' => SchoolType::Training, 'status' => SchoolStatus::Active, 'province_code' => '11', 'province' => 'Hà Nội', 'address_detail' => 'Địa chỉ mẫu', 'phone' => '0900000009']);
            $teacher = Teacher::create([
                'exam_school_id' => $school->id, 'name' => 'Thầy mẫu AMI', 'phone' => self::TEACHER_PHONE, 'license_classes' => ['B'],
                'vehicle_plate' => '30A-000.01', 'vehicle_type' => 'Số sàn', 'training_ground' => 'Bãi tập Sa hình số 1',
                'status' => TeacherStatus::Approved, 'approved_at' => now(),
            ]);
            AppAccount::create(['role' => AppAccount::TEACHER, 'teacher_id' => $teacher->id, 'phone' => $teacher->phone, 'password' => $password]);

            $manager = Teacher::create([
                'exam_school_id' => $school->id, 'position' => TeacherPosition::Manager, 'name' => 'Điều hành mẫu AMI', 'phone' => self::MANAGER_PHONE,
                'license_classes' => ['B'], 'status' => TeacherStatus::Approved, 'approved_at' => now(),
            ]);
            AppAccount::create(['role' => AppAccount::TEACHER, 'teacher_id' => $manager->id, 'phone' => $manager->phone, 'password' => $password]);
            $course = TrainingCourse::create([
                'exam_school_id' => $school->id, 'license_class_code' => 'B', 'program' => 'B-MT', 'name' => 'Khóa hạng B (mẫu)', 'status' => 'studying', 'code' => '01003K'.today()->subMonth()->format('y').'0024', 'starts_on' => today()->subMonth(),
                'ends_on' => today()->subMonth()->addDays(85), 'class_theory_students' => 20, 'remote_theory_students' => 10, 'created_by_teacher_id' => $manager->id,
            ]);

            $student = $this->student('Học viên mẫu', self::STUDENT_PHONE, $course);
            $other = $this->student('Học viên mẫu 2', '0900000003', $course);
            AppAccount::create(['role' => AppAccount::STUDENT, 'student_id' => $student->id, 'phone' => $student->phone, 'password' => $password]);
            $student->charges()->create(['name' => 'Trọn gói hạng B', 'amount' => 15_000_000]);
            $student->installments()->createMany([
                ['name' => 'Đợt 1', 'amount' => 8_000_000, 'due_date' => today()->subMonth()],
                ['name' => 'Đợt 2', 'amount' => 7_000_000, 'due_date' => today()->addMonth()],
            ]);
            $student->payments()->create(['amount' => 8_000_000, 'paid_at' => today()->subMonth(), 'method' => 'transfer']);

            $this->pastSessions($teacher, $student);
            $this->upcomingSessions($teacher, $student, $other);

            ExamEvent::create([
                'exam_school_id' => $school->id, 'name' => 'Sát hạch hạng B (mẫu)', 'license_class_code' => 'B',
                'starts_at' => today()->addDays(20)->setTime(7, 30), 'location' => $school->name, 'status' => 'approved',
            ])->registrations()->create(['student_id' => $student->id]);
        });
    }

    private function student(string $name, string $phone, TrainingCourse $course): Student
    {
        $student = Student::create(['name' => $name, 'phone' => $phone, 'license_interest' => 'Hạng B']);
        $student->enrollment()->create([
            'exam_school_id' => $course->exam_school_id, 'license_class_code' => $course->license_class_code, 'training_course_id' => $course->id,
            'course_code' => $course->code, 'status' => 'studying',
            'session_quota' => 40,
        ] + app(TrainingRules::class)->snapshotFor($course->program, $course, null));

        return $student;
    }

    private function pastSessions(Teacher $teacher, Student $student): void
    {
        foreach ([[9, TrainingType::Road, 85, 5], [6, TrainingType::Yard, 14, 4], [3, TrainingType::Road, 92, null]] as [$ago, $type, $km, $stars]) {
            $start = today()->subDays($ago)->setTime(8, 0);
            $booking = $teacher->sessions()->create([
                'type' => $type, 'content' => $type === TrainingType::Yard ? 'Bài 1 - 5' : 'Đường trường tuyến 1', 'location' => 'Bãi tập Sa hình số 1',
                'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'finished_at' => $start->copy()->addHours(2),
            ])->bookings()->create(['student_id' => $student->id, 'status' => 'completed']);
            $booking->results()->create(['version' => 1, 'present' => true, 'hours' => 2, 'km' => $km, 'comment' => 'Giữ tốc độ đều, cần nhìn gương sớm hơn.']);
            if ($stars !== null) {
                $booking->review()->create(['teacher_id' => $teacher->id, 'stars' => $stars, 'criteria' => ['on_time' => 5, 'clarity' => $stars, 'attitude' => 5, 'safety' => 5], 'comment' => 'Dạy dễ hiểu.']);
            }
        }
    }

    private function upcomingSessions(Teacher $teacher, Student $student, Student $other): void
    {
        foreach (range(0, 6) as $day) {
            foreach ([8, 10, 14, 16, 19] as $hour) {
                $start = today()->addDays($day)->setTime($hour, 0);
                $session = $teacher->sessions()->create([
                    'type' => $hour < 12 ? TrainingType::Yard : TrainingType::Road, 'content' => $hour < 12 ? 'Bài 1 - 5' : 'Đường trường tuyến 1',
                    'location' => 'Bãi tập Sa hình số 1', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'capacity' => 1, 'cancel_hours' => 12,
                ]);
                if ($day === 0 && $hour === 8) {
                    $session->bookings()->create(['student_id' => $other->id, 'status' => 'confirmed']);
                } elseif ($day === 1 && $hour === 8) {
                    $session->bookings()->create(['student_id' => $student->id, 'status' => 'confirmed']);
                } elseif ($day === 1 && $hour === 14) {
                    $session->bookings()->create(['student_id' => $other->id]);
                }
            }
        }
    }
}
