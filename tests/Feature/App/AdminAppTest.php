<?php

namespace Tests\Feature\App;

use App\Enums\TeacherStatus;
use App\Models\AdminUser;
use App\Models\AppAccount;
use App\Models\AppClientLog;
use App\Models\ExamEvent;
use App\Models\SessionReview;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminAppTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]), 'admin');
    }

    public function test_pages_require_admin(): void
    {
        auth('admin')->logout();
        foreach (['teachers', 'app-sessions', 'app-reviews', 'app-exams', 'app-logs', "students/{$this->student->id}/app"] as $path) {
            $this->get("/admin/{$path}")->assertRedirect('/admin/login');
        }
    }

    public function test_admin_prepares_a_student_for_the_app(): void
    {
        $student = Student::factory()->create();
        $base = "/admin/students/{$student->id}/app";
        $this->get($base)->assertOk();
        $this->post("{$base}/account", ['password' => 'ngan'])->assertSessionHasErrors('password');
        $this->post("{$base}/account", ['password' => 'mat-khau-dau'])->assertSessionHasNoErrors();
        $this->put("{$base}/enrollment", ['exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'status' => 'studying'])->assertSessionHasNoErrors();
        $this->put("{$base}/profile", ['name' => 'Tên mới', 'birth_date' => '2000-01-02', 'id_number' => '123'])->assertSessionHasErrors('id_number');
        $this->put("{$base}/profile", ['name' => 'Tên mới', 'birth_date' => '2000-01-02', 'id_number' => '001200000001'])->assertSessionHasNoErrors();
        $this->postJson('/v1/app/auth/login', ['role' => 'student', 'phone' => $student->phone, 'password' => 'mat-khau-dau'])->assertOk()->assertJsonPath('data.account.name', 'Tên mới');

        $this->put("{$base}/account/active")->assertRedirect();
        $this->assertFalse($student->account()->first()->is_active);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->get('/admin/students')->assertOk()->assertSee($base);
    }

    public function test_tuition_entries(): void
    {
        $base = "/admin/students/{$this->student->id}/app";
        $this->post("{$base}/money/charges", ['name' => 'Trọn gói', 'amount' => 15000000])->assertSessionHasNoErrors();
        $this->post("{$base}/money/installments", ['name' => 'Đợt 1', 'amount' => 5000000, 'due_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->post("{$base}/money/payments", ['amount' => -5, 'paid_at' => today()->toDateString(), 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->post("{$base}/money/payments", ['amount' => 6000000, 'paid_at' => today()->toDateString(), 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post("{$base}/money/payments", ['amount' => -1000000, 'paid_at' => today()->toDateString(), 'method' => 'adjustment', 'note' => 'Ghi nhầm'])->assertSessionHasNoErrors();
        $this->assertSame(10000000, $this->student->debt());
        $this->delete("{$base}/money/payments/1")->assertNotFound();
        $this->get($base)->assertOk()->assertSee('10.000.000đ');
    }

    public function test_documents_are_reviewed_with_a_notice(): void
    {
        Storage::fake('local')->put('student-documents/a.jpg', 'x');
        $document = $this->student->documents()->create(['type' => 'health', 'file' => 'student-documents/a.jpg']);
        $base = "/admin/students/{$this->student->id}/app/documents/{$document->id}";
        $this->get($base)->assertOk();
        $this->put($base, ['status' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->put($base, ['status' => 'rejected', 'review_note' => 'Ảnh mờ'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $document->fresh()->status);
        $this->assertStringContainsString('Ảnh mờ', $this->studentAccount->notifications()->first()->body);
    }

    public function test_teacher_is_created_approved_and_locked(): void
    {
        $pending = Teacher::factory()->pending()->for($this->school, 'school')->create();
        $this->get('/admin/teachers')->assertOk()->assertSee($pending->name);
        $this->put("/admin/teachers/{$pending->id}/status", ['status' => 'rejected'])->assertSessionHasErrors('status_note');
        $this->put("/admin/teachers/{$pending->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(TeacherStatus::Approved, $pending->fresh()->status);

        $body = ['name' => 'Giáo viên mới', 'phone' => '0988 777 666', 'exam_school_id' => $this->school->id, 'license_classes' => ['B', 'C1']];
        $this->post('/admin/teachers', $body)->assertSessionHasNoErrors();
        $teacher = Teacher::query()->where('phone', '0988777666')->firstOrFail();
        $this->post("/admin/teachers/{$teacher->id}/account", ['password' => 'mat-khau-dau'])->assertSessionHasNoErrors();
        $this->put("/admin/teachers/{$teacher->id}", ['phone' => $this->teacher->phone] + $body)->assertSessionHasErrors('phone');
        $this->put("/admin/teachers/{$teacher->id}", ['phone' => '0988777555'] + $body)->assertSessionHasNoErrors();
        $account = AppAccount::query()->where('teacher_id', $teacher->id)->firstOrFail();
        $this->assertSame('0988777555', $account->phone);
        $this->assertTrue(Hash::check('mat-khau-dau', $account->password));
        $this->get("/admin/teachers/{$teacher->id}/edit?modal=1")->assertOk();
        $this->get('/admin/teachers/create')->assertOk();
    }

    public function test_sessions_reviews_and_logs(): void
    {
        $booking = $this->pastBooking();
        $session = $this->makeSession();
        $session->bookings()->create(['student_id' => $this->student->id]);
        $this->get('/admin/app-sessions?date='.$session->starts_at->toDateString())->assertOk()->assertSee($this->student->name);
        $this->post("/admin/app-sessions/{$session->id}/cancel", ['reason' => 'Mưa bão'])->assertSessionHasNoErrors();
        $this->post("/admin/app-sessions/{$session->id}/cancel", ['reason' => 'Mưa bão'])->assertSessionHasErrors('app');

        $review = SessionReview::create(['session_booking_id' => $booking->id, 'teacher_id' => $this->teacher->id, 'stars' => 1, 'comment' => 'Không đúng', 'reported_at' => now(), 'report_reason' => 'Nhầm']);
        $this->get('/admin/app-reviews?reported=1')->assertOk()->assertSee('Không đúng');
        $this->get("/admin/app-reviews/{$review->id}/edit")->assertOk();
        $this->put("/admin/app-reviews/{$review->id}", ['is_hidden' => 1, 'is_excluded' => 1])->assertSessionHasErrors('moderation_note');
        $this->put("/admin/app-reviews/{$review->id}", ['is_hidden' => 1, 'is_excluded' => 1, 'moderation_note' => 'Nhầm buổi'])->assertSessionHasNoErrors();
        $this->asTeacher()->getJson('/v1/app/teacher/reviews')->assertJsonPath('data.count', 0)->assertJsonPath('data.recent.0.comment', null);

        AppClientLog::create(['client_id' => fake()->uuid(), 'level' => 'error', 'code' => 'network_error', 'message' => 'Mất mạng', 'occurred_at' => now()]);
        $this->get('/admin/app-logs?q=network')->assertOk()->assertSee('Mất mạng');
    }

    public function test_exam_is_scheduled_and_graded(): void
    {
        $this->get('/admin/app-exams/create')->assertOk();
        $body = ['name' => 'Sát hạch', 'exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'location' => 'Sân 1', 'status' => 'approved'];
        $this->setPaidTuition($this->student);
        $this->post('/admin/app-exams', $body)->assertSessionHasNoErrors();
        $exam = ExamEvent::query()->firstOrFail();
        $this->post("/admin/app-exams/{$exam->id}/students", ['student_id' => $this->student->id])->assertSessionHasErrors('app');
        $this->post("/admin/app-exams/{$exam->id}/students", ['student_id' => $this->student->id, 'override_reason' => 'Trường xác nhận bằng văn bản'])->assertSessionHasNoErrors();
        $this->assertSame('Trường xác nhận bằng văn bản', $exam->registrations()->sole()->override_reason);
        $this->put("/admin/app-exams/{$exam->id}", ['license_class_code' => 'C'] + $body)->assertSessionHasErrors('license_class_code');
        $this->put("/admin/app-exams/{$exam->id}", ['location' => 'Sân 2'] + $body)->assertSessionHasNoErrors();
        $id = $exam->registrations()->first()->id;
        $this->put("/admin/app-exams/{$exam->id}/results", ['results' => [$id => ['theory' => 'passed', 'yard' => 'failed']]])->assertSessionHasNoErrors();
        $this->assertSame(['Đã có kết quả thi', 'Lịch thi thay đổi', 'Bạn có lịch thi'], $this->studentAccount->notifications()->latest('id')->pluck('title')->all());
        $this->get("/admin/app-exams/{$exam->id}/edit")->assertOk()->assertSee($this->student->name);
        $this->get('/admin/app-exams')->assertOk()->assertSee('Sát hạch');
        $this->asStudent()->getJson('/v1/app/student/exams')->assertJsonPath('data.0.parts.0.result', 'passed')->assertJsonPath('data.0.parts.1.result', 'failed')->assertJsonCount(3, 'data.0.parts');
        $this->delete("/admin/app-exams/{$exam->id}/students/{$id}")->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_registrations', 0);
    }
}
