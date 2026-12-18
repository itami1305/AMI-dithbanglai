<?php

namespace Tests\Feature;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\AdminUser;
use App\Models\AppAccount;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use Illuminate\Support\Facades\Auth;
use Monolog\Handler\TestHandler;
use Tests\Feature\App\AppTestCase;

/** Trang quản trị web của giáo viên (/giao-vien). Luật nghiệp vụ chi tiết đã có ở SchoolManagerTest; ở đây kiểm tra đăng nhập, phân quyền và luồng trên web. */
class TeacherWebTest extends AppTestCase
{
    private const COURSE = [
        'code' => '01003K270030', 'name' => 'Khóa B 30', 'status' => 'upcoming', 'program' => 'B-MT', 'starts_on' => '2027-01-10', 'ends_on' => '2027-04-09',
        'class_theory_students' => '20', 'remote_theory_students' => '5', 'report_no' => '', 'reported_on' => '', 'is_open' => '1',
    ];

    private function login(bool $manager = true): static
    {
        $this->teacher->update(['position' => $manager ? TeacherPosition::Manager : TeacherPosition::Instructor]);
        $this->post('/giao-vien/dang-nhap', ['phone' => $this->teacher->phone, 'password' => 'mat-khau-gv'])->assertRedirect(route('teacher.home'));

        return $this;
    }

    public function test_only_active_approved_teachers_can_log_in(): void
    {
        $this->get('/giao-vien')->assertRedirect(route('teacher.login'));
        $this->get('/giao-vien/dang-nhap')->assertOk();
        $try = fn (string $phone, string $password) => $this->from('/giao-vien/dang-nhap')->post('/giao-vien/dang-nhap', compact('phone', 'password'));

        $try($this->teacher->phone, 'sai-mat-khau')->assertSessionHasErrors(['phone' => 'Số điện thoại hoặc mật khẩu không đúng.']);
        $try($this->student->phone, 'mat-khau-hv')->assertSessionHasErrors('phone');
        $this->teacher->update(['status' => TeacherStatus::Pending]);
        $try($this->teacher->phone, 'mat-khau-gv')->assertSessionHasErrors(['phone' => 'Tài khoản chưa được duyệt. Bạn đăng nhập được sau khi trường hoặc AMI duyệt.']);
        $this->teacher->update(['status' => TeacherStatus::Approved]);
        $this->teacherAccount->update(['is_active' => false]);
        $try($this->teacher->phone, 'mat-khau-gv')->assertSessionHasErrors(['phone' => 'Tài khoản đã bị khóa. Vui lòng liên hệ AMI.']);
        $this->assertGuest('teacher');

        $this->teacherAccount->update(['is_active' => true]);
        $this->login();
        $this->assertNotNull($this->teacherAccount->fresh()->last_login_at);
        $this->get('/giao-vien/dang-nhap')->assertRedirect(route('teacher.home'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/giao-vien/dang-xuat')->assertRedirect(route('teacher.login'));
        $this->assertGuest('teacher');
    }

    public function test_session_ends_when_the_teacher_is_blocked_or_the_password_changes_elsewhere(): void
    {
        $this->login()->get('/giao-vien')->assertOk();
        $this->teacherAccount->fresh()->update(['password' => 'mat-khau-khac']);
        Auth::forgetGuards();
        $this->get('/giao-vien')->assertRedirect(route('teacher.login'));
        $this->assertGuest('teacher');

        $this->teacherAccount->fresh()->update(['password' => 'mat-khau-gv']);
        $this->login();
        $this->teacher->update(['status' => TeacherStatus::Rejected]);
        Auth::forgetGuards();
        $this->get('/giao-vien/hoc-vien')->assertRedirect(route('teacher.login'));
        $this->assertGuest('teacher');
    }

    public function test_changing_the_password_keeps_this_browser_and_signs_out_the_app(): void
    {
        $this->teacherAccount->createToken('app', ['teacher']);
        $this->login();
        $body = ['current_password' => 'mat-khau-gv', 'password' => 'mat-khau-moi', 'password_confirmation' => 'mat-khau-moi'];
        $this->put('/giao-vien/mat-khau', ['current_password' => 'sai'] + $body)->assertSessionHasErrors('current_password');
        $this->put('/giao-vien/mat-khau', ['password_confirmation' => 'khac'] + $body)->assertSessionHasErrors('password');
        $this->put('/giao-vien/mat-khau', $body)->assertSessionHasNoErrors();
        Auth::forgetGuards();
        $this->get('/giao-vien')->assertOk();
        $this->assertSame(0, $this->teacherAccount->tokens()->count());
    }

    public function test_instructor_only_reads_the_school_and_students_of_own_classes(): void
    {
        [$other] = $this->makeStudent(['license_class_code' => 'C1']);
        $this->login(false)->get('/giao-vien')->assertOk()->assertSee('Ca dạy của tôi hôm nay')->assertDontSee('Giáo viên chờ duyệt');
        $this->get('/giao-vien/truong')->assertOk()->assertSee($this->school->name)->assertDontSee('Sửa thông tin');
        $this->get('/giao-vien/hoc-vien')->assertOk()->assertSee($this->student->name)->assertDontSee($this->student->phone)->assertDontSee($other->name);
        // Không xem được số thì cũng không dò số qua ô tìm kiếm.
        $this->get('/giao-vien/hoc-vien?q='.$this->student->phone)->assertOk()->assertDontSee($this->student->name);

        foreach (['/truong/sua', '/khoa', '/khoa/tao', '/doi-ngu', "/hoc-vien/{$this->student->id}"] as $path) {
            $this->get('/giao-vien'.$path)->assertForbidden();
        }
        $this->put('/giao-vien/truong', ['has_dat' => 1])->assertForbidden();
        $this->post('/giao-vien/khoa', self::COURSE)->assertForbidden();
    }

    public function test_manager_edits_the_school_but_not_its_licence(): void
    {
        $this->login()->get('/giao-vien/truong/sua?modal=1')->assertOk()->assertSee(route('address.wards'));
        $body = ['phone' => '02431234567', 'has_dat' => '1', 'practice_vehicle_count' => '12', 'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Thôn 2'];
        $this->put('/giao-vien/truong', ['modal' => 1, 'name' => 'Tên giả', 'training_license_no' => 'GIA'] + $body)->assertRedirect(route('teacher.school.edit', ['modal' => 1, 'saved' => 1]));
        $school = $this->school->fresh();
        $this->assertSame(['02431234567', 12, 'Thôn 2, Xã Minh Châu, Hà Nội', $this->school->name, $this->school->training_license_no], [$school->phone, (int) $school->practice_vehicle_count, $school->fullAddress(), $school->name, $school->training_license_no]);
        $this->put('/giao-vien/truong', ['ward_id' => '999999'] + $body)->assertSessionHasErrors('ward_id');
    }

    public function test_manager_manages_courses_of_own_school_only(): void
    {
        $this->school->update(['registry_code' => '01003']);
        $this->login()->get('/giao-vien/khoa/tao')->assertOk()->assertSee('Tự tạo khi lưu')->assertDontSee('name="code"', false);
        $this->post('/giao-vien/khoa', self::COURSE)->assertSessionHasNoErrors();
        $course = $this->school->trainingCourses()->sole();
        $this->assertSame([$this->teacher->id, 'B', '01003K270001'], [$course->created_by_teacher_id, $course->license_class_code, $course->code]);
        $this->post('/giao-vien/khoa', self::COURSE)->assertSessionHasErrors(['app' => 'Khóa này vừa được tạo với mã 01003K270001.']);
        $this->post('/giao-vien/khoa', ['ends_on' => '2027-12-01'] + self::COURSE)->assertSessionHasErrors('ends_on');

        $this->put("/giao-vien/khoa/{$course->id}", ['name' => 'Tên mới', 'is_open' => '0'] + self::COURSE)->assertSessionHasNoErrors();
        $this->assertSame(['Tên mới', false], [$course->fresh()->name, $course->fresh()->is_open]);
        $this->get('/giao-vien/khoa?status=upcoming&q=Tên')->assertOk()->assertSee('01003K270030');
        $this->get("/giao-vien/khoa/{$course->id}")->assertOk()->assertSee('Tên mới');

        $foreign = TrainingCourse::factory()->create();
        $this->get("/giao-vien/khoa/{$foreign->id}")->assertNotFound();
        $this->put("/giao-vien/khoa/{$foreign->id}", self::COURSE)->assertNotFound();
    }

    public function test_manager_reviews_teachers_of_own_school_only(): void
    {
        $pending = Teacher::factory()->pending()->for($this->school, 'school')->create();
        $outsider = Teacher::factory()->pending()->create();
        $this->login()->get('/giao-vien')->assertOk()->assertSee('1 giáo viên chờ duyệt');
        $this->get('/giao-vien/doi-ngu?status=pending')->assertOk()->assertSee($pending->name)->assertDontSee($outsider->name);
        $this->get("/giao-vien/doi-ngu/{$pending->id}")->assertOk()->assertSee('Duyệt giáo viên');
        $this->put("/giao-vien/doi-ngu/{$pending->id}/duyet", ['status' => 'rejected'])->assertSessionHasErrors('reason');
        $this->put("/giao-vien/doi-ngu/{$pending->id}/duyet", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame([TeacherStatus::Approved, $this->teacher->id], [$pending->fresh()->status, $pending->fresh()->reviewed_by_teacher_id]);

        $pending->update(['status' => TeacherStatus::Rejected, 'reviewed_by_teacher_id' => null]);
        $this->get("/giao-vien/doi-ngu/{$pending->id}")->assertOk()->assertDontSee('Duyệt giáo viên');
        $this->put("/giao-vien/doi-ngu/{$pending->id}/duyet", ['status' => 'approved'])->assertSessionHasErrors('app');

        $this->get("/giao-vien/doi-ngu/{$outsider->id}")->assertNotFound();
        $this->put("/giao-vien/doi-ngu/{$outsider->id}/duyet", ['status' => 'approved'])->assertNotFound();
    }

    public function test_manager_completes_the_enrolment_of_own_students_only(): void
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create();
        $new = Student::factory()->create();
        $new->enrollment()->create(['exam_school_id' => $this->school->id, 'license_class_code' => 'B']);
        $foreign = Student::factory()->create();
        $foreign->enrollment()->create(['exam_school_id' => TrainingCourse::factory()->create()->exam_school_id, 'license_class_code' => 'B']);
        $this->student->enrollment->update(['training_course_id' => $course->id]);

        $this->login()->get('/giao-vien/hoc-vien')->assertOk()->assertSee($this->student->phone)->assertSee($new->name)->assertDontSee($foreign->name);
        $this->get('/giao-vien/hoc-vien?missing=1')->assertOk()->assertSee($new->name)->assertDontSee($this->student->name);
        $this->get("/giao-vien/hoc-vien?course={$course->id}&class=B")->assertOk()->assertSee($this->student->name)->assertDontSee($new->name);
        $this->get("/giao-vien/hoc-vien/{$new->id}")->assertOk()->assertSee('Bổ sung ghi danh')->assertSee($course->code);

        $this->put("/giao-vien/hoc-vien/{$new->id}/ghi-danh", ['training_course_id' => $course->id, 'program' => ''])->assertSessionHasNoErrors();
        $this->assertSame([$course->id, 'B-MT'], [$new->enrollment->fresh()->training_course_id, $new->enrollment->fresh()->program->value]);
        $this->put("/giao-vien/hoc-vien/{$new->id}/ghi-danh", ['training_course_id' => $course->id])->assertSessionHasErrors('app');
        $this->pastBooking();
        $this->get("/giao-vien/hoc-vien/{$this->student->id}")->assertOk()->assertDontSee('Bổ sung ghi danh')->assertSee('Đã xác nhận');
        $this->get("/giao-vien/hoc-vien/{$foreign->id}")->assertNotFound();
        $this->put("/giao-vien/hoc-vien/{$foreign->id}/ghi-danh", ['program' => 'B-MT'])->assertNotFound();
    }

    public function test_audit_names_the_teacher_even_when_an_admin_shares_the_browser(): void
    {
        config(['logging.channels.audit_test' => ['driver' => 'monolog', 'handler' => TestHandler::class], 'logging.audit_channel' => 'audit_test']);
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->actingAs($admin, 'admin');
        Auth::shouldUse('admin');
        $this->login()->put('/giao-vien/truong', ['phone' => '02431234567', 'has_dat' => '1', 'province_code' => '11', 'address_detail' => 'Số 1'])->assertSessionHasNoErrors();

        $record = collect(app('log')->channel('audit_test')->getLogger()->getHandlers()[0]->getRecords())->last(fn ($record): bool => $record['message'] === 'data.updated' && $record['context']['model'] === 'ExamSchool');
        $this->assertSame('teacher#'.AppAccount::query()->where('teacher_id', $this->teacher->id)->value('id'), $record['context']['actor']);
    }
}
