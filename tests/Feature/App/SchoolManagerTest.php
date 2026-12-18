<?php

namespace Tests\Feature\App;

use App\Enums\LeadStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\AdminUser;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Services\App\SchoolManagerAccounts;

class SchoolManagerTest extends AppTestCase
{
    private const COURSE = [
        'code' => ' 01003k27 0030 ', 'name' => 'Khóa B 30', 'status' => 'upcoming', 'program' => 'B-MT', 'starts_on' => '2027-01-10', 'ends_on' => '2027-04-09',
        'class_theory_students' => 20, 'remote_theory_students' => 5, 'report_no' => null, 'reported_on' => null, 'is_open' => true,
    ];

    private function asManager(): static
    {
        $this->teacher->update(['position' => TeacherPosition::Manager]);

        return $this->asTeacher();
    }

    private function asAdmin(): static
    {
        return $this->actingAs(AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]), 'admin');
    }

    public function test_only_an_approved_manager_reaches_school_functions(): void
    {
        $this->asTeacher()->getJson('/v1/app/teacher/school/courses')->assertForbidden()->assertJsonPath('error.code', 'manager_only');
        $this->postJson('/v1/app/teacher/school/courses', self::COURSE)->assertForbidden();
        $this->getJson('/v1/app/teacher/school/teachers')->assertForbidden();
        $this->asManager()->getJson('/v1/app/teacher/school')->assertOk()->assertJsonPath('data.name', $this->school->name)->assertJsonPath('data.can_manage', true);
        $this->getJson('/v1/app/me')->assertJsonPath('data.teacher_position', 'manager')->assertJsonPath('data.subtitle', 'GV điều hành • '.$this->school->name);
        $this->teacher->update(['status' => TeacherStatus::Rejected]);
        $this->asTeacher()->getJson('/v1/app/teacher/school')->assertForbidden()->assertJsonPath('error.code', 'teacher_not_approved');
    }

    public function test_instructor_sees_own_school_but_cannot_edit_it(): void
    {
        Teacher::factory()->pending()->for($this->school, 'school')->create();
        $this->asTeacher()->getJson('/v1/app/teacher/school')->assertOk()->assertJsonPath('data.name', $this->school->name)
            ->assertJsonPath('data.can_manage', false)->assertJsonPath('data.pending_teachers', 0);

        $body = ['phone' => '02499999999', 'has_dat' => true, 'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Thôn 2'];
        $this->putJson('/v1/app/teacher/school', $body)->assertForbidden()->assertJsonPath('error.code', 'manager_only');
        $this->assertSame($this->school->phone, $this->school->fresh()->phone);
    }

    public function test_registration_cannot_claim_the_manager_position_and_alerts_the_manager(): void
    {
        $this->asManager();
        $this->postJson('/v1/app/auth/register-teacher', [
            'name' => 'Người mới', 'phone' => '0977000111', 'password' => 'mat-khau-moi', 'exam_school_id' => $this->school->id,
            'license_classes' => ['B'], 'position' => 'manager', 'status' => 'approved',
        ])->assertCreated()->assertJsonPath('data.account.teacher_position', 'instructor')->assertJsonPath('data.account.teacher_status', 'pending');
        $this->assertSame('school/teachers', $this->teacherAccount->notifications()->sole()->link);
    }

    public function test_manager_edits_school_contact_but_not_its_licence(): void
    {
        $body = ['phone' => '02431234567', 'has_dat' => true, 'practice_vehicle_count' => 12, 'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Thôn 2'];
        $this->asManager()->putJson('/v1/app/teacher/school', $body + ['name' => 'Tên giả', 'training_license_no' => 'GP-GIA', 'type' => 'both'])
            ->assertOk()->assertJsonPath('data.address', 'Thôn 2, Xã Minh Châu, Hà Nội');
        $school = $this->school->fresh();
        $this->assertSame('02431234567', $school->phone);
        $this->assertSame([$this->school->name, $this->school->training_license_no, $this->school->type], [$school->name, $school->training_license_no, $school->type]);
        $this->putJson('/v1/app/teacher/school', ['ward_id' => '999999'] + $body)->assertUnprocessable();
        $this->assertNotEmpty($this->getJson('/v1/app/teacher/school/wards?province=11')->assertOk()->json('data'));
    }

    public function test_manager_creates_and_edits_courses_of_own_school_only(): void
    {
        $this->school->update(['registry_code' => '01003']);
        $id = $this->asManager()->postJson('/v1/app/teacher/school/courses', self::COURSE)->assertCreated()->assertJsonPath('data.code', '01003K270001')
            ->assertJsonPath('data.license_class', 'B')->assertJsonPath('data.program_label', 'B số cơ khí')->assertJsonPath('data.report_due_on', '2027-01-19')->json('data.id');
        $this->postJson('/v1/app/teacher/school/courses', self::COURSE)->assertConflict()->assertJsonPath('error.code', 'course_repeated');
        TrainingCourse::factory()->for($this->school, 'school')->create(['code' => '01003K270077']);
        $this->putJson("/v1/app/teacher/school/courses/{$id}", ['code' => '01003K270077'] + self::COURSE)->assertConflict()->assertJsonPath('error.code', 'course_code_taken');

        $this->student->enrollment->update(['training_course_id' => $id, 'course_code' => '01003K270030']);
        $this->putJson("/v1/app/teacher/school/courses/{$id}", ['program' => 'B-AT'] + self::COURSE)->assertConflict()->assertJsonPath('error.code', 'course_in_use');
        $this->putJson("/v1/app/teacher/school/courses/{$id}", ['code' => '01003K270031', 'is_open' => false] + self::COURSE)->assertOk()->assertJsonPath('data.students', 1);
        $this->assertSame('01003K270031', $this->student->enrollment->fresh()->course_code);

        $other = TrainingCourse::factory()->create();
        $this->putJson("/v1/app/teacher/school/courses/{$other->id}", self::COURSE)->assertNotFound();
        $this->getJson('/v1/app/teacher/school/courses')->assertJsonCount(2, 'data');

        $this->school->update(['type' => 'exam_center']);
        $this->asTeacher()->postJson('/v1/app/teacher/school/courses', ['code' => '01003K270040'] + self::COURSE)->assertConflict()->assertJsonPath('error.code', 'school_not_training');
    }

    public function test_server_numbers_new_courses_by_school_and_opening_year(): void
    {
        $url = '/v1/app/teacher/school/courses';
        $create = fn (string $name, array $change = []) => $this->postJson($url, ['code' => '99999K279999', 'name' => $name] + $change + self::COURSE)->assertCreated()->json('data.code');
        $this->asManager();

        $temporary = sprintf('%05d', $this->school->id);
        $this->assertSame("{$temporary}K270001", $create('Chưa có mã cơ sở'));

        $this->school->update(['registry_code' => '01003']);
        TrainingCourse::factory()->create(['code' => '01003K270500']);
        TrainingCourse::factory()->for($this->school, 'school')->create(['code' => 'K01']);
        TrainingCourse::factory()->for($this->school, 'school')->create(['code' => '01003K270007']);
        $this->assertSame(['01003K270008', '01003K270009'], [$create('Một'), $create('Hai')]);
        $this->assertSame('01003K280001', $create('Năm sau', ['starts_on' => '2028-01-10', 'ends_on' => '2028-03-30']));

        TrainingCourse::factory()->for($this->school, 'school')->create(['code' => '01003K279999']);
        $this->postJson($url, ['name' => 'Hết số'] + self::COURSE)->assertConflict()->assertJsonPath('error.code', 'course_code_exhausted');
    }

    public function test_course_follows_the_registration_report_rules(): void
    {
        $this->school->update(['registry_code' => '01003']);
        $this->asManager();
        $url = '/v1/app/teacher/school/courses';
        $cases = [
            'program' => [['program' => 'B'], ['program' => null]],
            'ends_on' => [['ends_on' => null], ['ends_on' => '2027-01-10'], ['ends_on' => '2027-04-10'], ['program' => 'B>C', 'ends_on' => '2027-03-11'], ['program' => 'A1', 'ends_on' => '2027-01-20']],
            'class_theory_students' => [['class_theory_students' => 0, 'remote_theory_students' => 0]],
            'reported_on' => [['report_no' => '12/BC']],
            'report_no' => [['reported_on' => '2027-01-11']],
            'name' => [['name' => '']],
            'status' => [['status' => 'khac']],
            'decided_on' => [['decision_no' => '5/QĐ']],
            'decision_no' => [['decided_on' => '2027-01-05']],
            'theory_test_on' => [['theory_test_on' => '2027-01-09'], ['theory_test_on' => '2027-04-10'], ['theory_test_on' => '10/01/2027']],
            'practice_test_on' => [['practice_test_on' => '2027-04-10']],
            'exam_expected_on' => [['exam_expected_on' => '2027-04-08']],
            'teachers_in_use' => [['course_teachers' => 10, 'teachers_in_use' => 9]],
            'vehicles_in_use' => [['course_vehicles' => 10, 'vehicles_in_use' => 9]],
        ];
        foreach ($cases as $field => $changes) {
            foreach ($changes as $change) {
                $this->assertSame([$field], array_keys($this->postJson($url, $change + self::COURSE)->assertUnprocessable()->json('error.details')), json_encode($change));
            }
        }
        $course = TrainingCourse::factory()->for($this->school, 'school')->create(['code' => '01003K270001']);
        foreach (['', 'B-K30', '01003K260030', '01004K270030', '01003K270000'] as $code) {
            $this->assertSame(['code'], array_keys($this->putJson("{$url}/{$course->id}", ['code' => $code] + self::COURSE)->assertUnprocessable()->json('error.details')), $code);
        }
        $this->postJson($url, ['program' => 'B>C', 'ends_on' => '2027-03-10', 'report_no' => '12/BC', 'reported_on' => '2027-01-11'] + self::COURSE)
            ->assertCreated()->assertJsonPath('data.license_class', 'C')->assertJsonPath('data.is_upgrade', true)->assertJsonPath('data.reported_on', '2027-01-11');
    }

    public function test_course_keeps_its_plan_and_students_see_the_schedule(): void
    {
        $extra = [
            'decision_no' => '5/QĐ', 'decided_on' => '2027-01-05', 'theory_test_on' => '2027-03-01', 'practice_test_on' => '2027-04-01', 'public_starts_on' => '2027-01-12',
            'roster_closes_on' => '2027-01-08', 'basic_yard_on' => '2027-01-20', 'dat_starts_on' => '2027-02-01', 'figure_yard_on' => '2027-03-05', 'exam_expected_on' => '2027-04-20',
            'course_teachers' => 15, 'teachers_in_use' => 30, 'course_vehicles' => 10, 'vehicles_in_use' => 20, 'note' => 'Học buổi tối',
        ];
        $response = $this->asManager()->postJson('/v1/app/teacher/school/courses', $extra + self::COURSE)->assertCreated()->assertJsonPath('data.status_label', 'Sắp khai giảng');
        foreach ($extra as $field => $value) {
            $response->assertJsonPath("data.{$field}", $value);
        }
        $id = $response->json('data.id');
        $this->student->enrollment->update(['training_course_id' => $id]);
        $this->putJson("/v1/app/teacher/school/courses/{$id}", ['status' => 'finished', 'is_open' => true] + $extra + self::COURSE)->assertOk()->assertJsonPath('data.is_open', false);

        $this->asStudent()->getJson('/v1/app/student/profile')->assertOk()->assertJsonPath('data.enrollment.course_name', 'Khóa B 30')
            ->assertJsonPath('data.enrollment.schedule.0', ['label' => 'Khai giảng', 'date' => '2027-01-12'])->assertJsonCount(8, 'data.enrollment.schedule');
    }

    public function test_course_saved_before_the_rules_keeps_its_code_and_programs_follow_the_school_licence(): void
    {
        $old = TrainingCourse::factory()->for($this->school, 'school')->create(['code' => 'K01', 'program' => null, 'ends_on' => null]);
        $this->asManager()->putJson("/v1/app/teacher/school/courses/{$old->id}", ['code' => 'K01'] + self::COURSE)->assertOk()->assertJsonPath('data.program', 'B-MT');

        $this->school->licenseClasses()->sync(LicenseClass::query()->where('code', 'B')->pluck('id'));
        $this->getJson('/v1/app/teacher/school')->assertJsonPath('data.programs.0.value', 'B-AT')->assertJsonPath('data.programs.0.practice_km', 950)->assertJsonCount(2, 'data.programs');
        $this->postJson('/v1/app/teacher/school/courses', ['program' => 'C1'] + self::COURSE)->assertUnprocessable();
    }

    public function test_manager_reviews_instructors_of_own_school_only(): void
    {
        $pending = Teacher::factory()->pending()->for($this->school, 'school')->create();
        $url = "/v1/app/teacher/school/teachers/{$pending->id}/status";
        $this->asManager()->getJson('/v1/app/teacher/school/teachers')->assertJsonCount(1, 'data')->assertJsonPath('data.0.can_review', true);
        $this->putJson($url, ['status' => 'rejected'])->assertUnprocessable();
        $this->putJson($url, ['status' => 'rejected', 'reason' => 'Thiếu chứng chỉ'])->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->putJson($url, ['status' => 'approved'])->assertOk();
        $this->assertSame([TeacherStatus::Approved, $this->teacher->id], [$pending->fresh()->status, $pending->fresh()->reviewed_by_teacher_id]);

        $pending->update(['status' => TeacherStatus::Rejected, 'reviewed_by_teacher_id' => null]);
        $this->putJson($url, ['status' => 'approved'])->assertConflict()->assertJsonPath('error.code', 'rejected_by_admin');

        $outsider = Teacher::factory()->pending()->create();
        $this->putJson("/v1/app/teacher/school/teachers/{$outsider->id}/status", ['status' => 'approved'])->assertNotFound();
        $colleague = Teacher::factory()->for($this->school, 'school')->create(['position' => TeacherPosition::Manager]);
        foreach ([$colleague->id, $this->teacher->id] as $id) {
            $this->putJson("/v1/app/teacher/school/teachers/{$id}/status", ['status' => 'rejected', 'reason' => 'x'])->assertForbidden();
        }
    }

    public function test_teacher_form_only_handles_instructors(): void
    {
        $body = ['name' => 'Giáo viên mới', 'phone' => '0988777666', 'exam_school_id' => $this->school->id, 'license_classes' => ['B'], 'position' => 'manager'];
        $this->asAdmin()->get('/admin/teachers/create')->assertOk()->assertDontSee('name="position"', false);
        $this->post('/admin/teachers', $body)->assertSessionHasNoErrors();
        $teacher = Teacher::query()->where('phone', '0988777666')->sole();
        $this->put("/admin/teachers/{$teacher->id}", $body)->assertSessionHasNoErrors();
        $this->assertFalse($teacher->fresh()->isManager());

        $teacher->update(['position' => TeacherPosition::Manager]);
        $this->get("/admin/teachers/{$teacher->id}/edit")->assertOk()->assertSee('Giáo viên điều hành');
        $this->put("/admin/teachers/{$teacher->id}", ['exam_school_id' => ExamSchool::factory()->create()->id] + $body)->assertSessionHasErrors('exam_school_id');
        $this->put("/admin/teachers/{$teacher->id}", ['name' => 'Tên mới'] + $body)->assertSessionHasNoErrors();
        $this->assertTrue($teacher->fresh()->isManager());
    }

    public function test_creating_a_school_creates_its_manager_account_once(): void
    {
        $body = ['name' => 'Trường mới', 'type' => 'training', 'status' => 'active', 'phone' => '024 3999 8888', 'province_code' => '11', 'address_detail' => 'Số 1'];
        $this->asAdmin()->post('/admin/content/schools', $body)->assertSessionHasNoErrors();
        $school = ExamSchool::query()->where('name', 'Trường mới')->sole();
        $password = decrypt(session(SchoolManagerAccounts::FLASH))[0]['password'];
        $this->assertMatchesRegularExpression('/^[a-z2-9]{4}(-[a-z2-9]{4}){2}$/', $password);
        $this->get('/admin/content/schools')->assertOk()->assertSee($password);
        $this->get('/admin/content/schools')->assertOk()->assertDontSee($password);
        $this->put("/admin/content/schools/{$school->id}", ['phone' => '02439990000'] + $body)->assertSessionHasNoErrors();
        $this->assertSame('02439998888', $school->managers()->sole()->phone);
        $this->get("/admin/content/schools/{$school->id}/edit")->assertOk()->assertSee('02439998888');
        $this->postJson('/v1/app/auth/login', ['role' => 'teacher', 'phone' => '02439998888', 'password' => '02439998888'])->assertUnauthorized();
        $this->postJson('/v1/app/auth/login', ['role' => 'teacher', 'phone' => '02439998888', 'password' => $password])
            ->assertOk()->assertJsonPath('data.account.teacher_position', 'manager')->assertJsonPath('data.account.subtitle', 'GV điều hành • Trường mới');
    }

    public function test_school_is_still_saved_when_the_manager_account_cannot_be_created(): void
    {
        $body = ['type' => 'training', 'status' => 'active', 'province_code' => '11', 'address_detail' => 'Số 1'];
        $this->asAdmin();
        foreach (['Thiếu số' => null, 'Trùng số' => $this->teacher->phone] as $name => $phone) {
            $response = $this->post('/admin/content/schools', $body + ['name' => $name, 'phone' => $phone])->assertSessionHasNoErrors();
            $this->assertStringContainsString('Chưa tạo được tài khoản điều hành', $response->getSession()->get('status'));
            $this->assertFalse(ExamSchool::query()->where('name', $name)->sole()->managers()->exists());
        }
        $school = ExamSchool::query()->where('name', 'Thiếu số')->sole();
        $this->put("/admin/content/schools/{$school->id}", $body + ['name' => 'Thiếu số', 'phone' => '0911000222'])->assertSessionHasNoErrors();
        $this->assertTrue($school->managers()->exists());
    }

    public function test_partner_school_gets_its_manager_only_after_approval(): void
    {
        $school = ExamSchool::factory()->create(['status' => 'pending', 'phone' => '0911000333']);
        $this->assertNull(app(SchoolManagerAccounts::class)->ensure($school));
        $this->asAdmin()->post("/admin/content/schools/{$school->id}/approve")->assertSessionHasNoErrors();
        $this->assertTrue($school->managers()->exists());
    }

    public function test_admin_enrolls_by_choosing_a_course_of_the_school(): void
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create(['code' => 'B-K30']);
        $closed = TrainingCourse::factory()->for($this->school, 'school')->create(['is_open' => false]);
        $foreign = TrainingCourse::factory()->create();
        $centre = ExamSchool::factory()->examCenter()->create();
        $url = "/admin/students/{$this->student->id}/app/enrollment";
        $body = ['exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'status' => 'studying'];

        $this->asAdmin()->put($url, $body)->assertSessionHasNoErrors();
        $this->assertSame('B-K24', $this->student->enrollment->fresh()->course_code);
        foreach ([$closed, $foreign] as $wrong) {
            $this->put($url, $body + ['training_course_id' => $wrong->id])->assertSessionHasErrors('training_course_id');
        }
        $this->put($url, ['license_class_code' => 'C1', 'training_course_id' => $course->id] + $body)->assertSessionHasErrors('training_course_id');
        $this->put($url, ['exam_school_id' => $centre->id] + $body)->assertSessionHasErrors('exam_school_id');
        $this->put($url, $body + ['training_course_id' => $course->id])->assertSessionHasNoErrors();
        $this->assertSame([$course->id, 'B-K30'], [$this->student->enrollment->fresh()->training_course_id, $this->student->enrollment->fresh()->course_code]);
        $this->get("/admin/students/{$this->student->id}/app")->assertOk()->assertSee('B-K30')->assertDontSee($centre->name);
    }

    public function test_lead_conversion_enrolls_with_the_chosen_course(): void
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create();
        $lead = Lead::factory()->status(LeadStatus::Won)->create(['phone' => '0911222333', 'course' => 'hang-b', 'exam_school_id' => $this->school->id]);
        $this->asAdmin()->get(route('admin.leads.convert.form', $lead))->assertOk()->assertSee($course->code)->assertSee('value="B" selected', false);
        $body = ['name' => 'Học viên mới', 'exam_school_id' => $this->school->id, 'tuition_mode' => 'later'];
        $this->post(route('admin.leads.convert', $lead), $body)->assertSessionHasErrors('license_class_code');
        $this->post(route('admin.leads.convert', $lead), $body + ['license_class_code' => 'B', 'training_course_id' => $course->id])->assertSessionHasNoErrors();
        $this->assertSame($course->code, Student::query()->where('lead_id', $lead->id)->sole()->enrollment->course_code);
    }
}
