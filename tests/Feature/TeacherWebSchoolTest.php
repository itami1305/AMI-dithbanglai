<?php

namespace Tests\Feature;

use App\Enums\SchoolEventKind;
use App\Enums\TeacherPosition;
use App\Http\Middleware\EnsureTeacherWeb;
use App\Models\SchoolEvent;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingVehicle;
use Tests\Feature\App\AppTestCase;

/** Phần chỉ giáo viên điều hành làm trên trang /giao-vien: xe, lớp, giấy phép dạy, chạy chip, thi tốt nghiệp. */
class TeacherWebSchoolTest extends AppTestCase
{
    private function login(bool $manager = true): static
    {
        $this->teacher->update(['position' => $manager ? TeacherPosition::Manager : TeacherPosition::Instructor]);

        $account = $this->teacherAccount->fresh();

        return $this->actingAs($account, 'teacher')->withSession([EnsureTeacherWeb::SESSION_KEY => EnsureTeacherWeb::mark($account->password)]);
    }

    /** @param array<string, mixed> $changes */
    private function event(SchoolEventKind $kind, array $changes = []): SchoolEvent
    {
        return SchoolEvent::create($changes + ['exam_school_id' => $this->school->id, 'kind' => $kind, 'name' => 'Đợt 1', 'license_class_code' => 'B', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(3), 'location' => 'Sân 1', 'capacity' => 10]);
    }

    /** @return array<string, mixed> */
    private function eventForm(array $changes = []): array
    {
        return $changes + ['name' => 'Đợt 1', 'license_class_code' => 'B', 'date' => today()->addDays(3)->toDateString(), 'start' => '08:00', 'end' => '11:00', 'location' => 'Sân 1', 'capacity' => 2];
    }

    public function test_instructor_cannot_reach_the_school_tools(): void
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create();
        $this->login(false)->get('/giao-vien')->assertOk()->assertDontSee('Xe tập lái')->assertDontSee('Thi tốt nghiệp');
        foreach (['xe', 'xe/tao', "khoa/{$course->id}/lop", 'to-chuc/chay-chip', 'to-chuc/thi-tot-nghiep/tao'] as $path) {
            $this->get("/giao-vien/{$path}")->assertForbidden();
        }
        $this->post('/giao-vien/xe', ['plate' => '30A'])->assertForbidden();
        $this->post('/giao-vien/to-chuc/chay-chip', $this->eventForm())->assertForbidden();
        $this->put("/giao-vien/doi-ngu/{$this->teacher->id}/giay-phep", ['teaching_permit_no' => 'A'])->assertForbidden();
    }

    public function test_manager_keeps_vehicles_of_own_school_only(): void
    {
        $body = ['plate' => ' 30a-123.45 ', 'name' => 'Vios', 'license_class_code' => 'B', 'transmission' => 'manual', 'teacher_id' => $this->teacher->id, 'status' => 'active', 'inspection_expires_on' => today()->addDays(10)->toDateString()];
        $this->login()->get('/giao-vien/xe/tao')->assertOk();
        $this->post('/giao-vien/xe', $body)->assertSessionHasNoErrors();
        $vehicle = $this->school->vehicles()->sole();
        $this->assertSame('30A-123.45', $vehicle->plate);
        $this->post('/giao-vien/xe', $body)->assertSessionHasErrors(['app' => 'Trường đã có xe mang biển số này.']);
        $this->put("/giao-vien/xe/{$vehicle->id}", ['teacher_id' => Teacher::factory()->create()->id] + $body)->assertSessionHasErrors('teacher_id');
        $this->get('/giao-vien/xe?expiring=1')->assertOk()->assertSee('30A-123.45')->assertSee('Sắp hết hạn');
        $this->get('/giao-vien')->assertOk()->assertSee('1 xe có giấy tờ hết hạn hoặc sắp hết hạn');
        $this->put("/giao-vien/xe/{$vehicle->id}", ['status' => 'retired'] + $body)->assertSessionHasNoErrors();
        $this->get('/giao-vien')->assertOk()->assertDontSee('1 xe có giấy tờ');

        $foreign = TrainingVehicle::factory()->create();
        $this->get('/giao-vien/xe')->assertOk()->assertDontSee($foreign->plate);
        $this->get("/giao-vien/xe/{$foreign->id}")->assertNotFound();
        $this->put("/giao-vien/xe/{$foreign->id}", $body)->assertNotFound();
    }

    public function test_manager_records_teaching_permits_and_is_reminded(): void
    {
        $colleague = Teacher::factory()->for($this->school, 'school')->create();
        $outsider = Teacher::factory()->create();
        $this->login()->put("/giao-vien/doi-ngu/{$colleague->id}/giay-phep", ['teaching_permit_no' => '', 'teaching_permit_expires_on' => '2027-01-01'])->assertSessionHasErrors('teaching_permit_no');
        $this->put("/giao-vien/doi-ngu/{$colleague->id}/giay-phep", ['teaching_permit_no' => 'GP-9', 'teaching_permit_expires_on' => today()->addDays(5)->toDateString()])->assertSessionHasNoErrors();
        $this->get('/giao-vien')->assertOk()->assertSee('1 giấy phép dạy lái hết hạn hoặc sắp hết hạn');
        $this->get('/giao-vien/doi-ngu?permit=1')->assertOk()->assertSee($colleague->name);
        $this->get("/giao-vien/doi-ngu/{$colleague->id}")->assertOk()->assertSee('GP-9');
        $this->put("/giao-vien/doi-ngu/{$outsider->id}/giay-phep", ['teaching_permit_no' => 'X'])->assertNotFound();
    }

    public function test_manager_splits_a_course_into_groups(): void
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create();
        $enrollment = $this->student->enrollment;
        $enrollment->update(['training_course_id' => $course->id]);
        [$outside] = $this->makeStudent();
        $base = "/giao-vien/khoa/{$course->id}/lop";

        $this->login()->post($base, ['name' => 'Lớp 1'])->assertSessionHasNoErrors();
        $this->post($base, ['name' => 'Lớp 1'])->assertSessionHasErrors('app');
        $group = $course->groups()->sole();
        $this->put("{$base}/hoc-vien", ['training_group_id' => $group->id, 'enrollment_ids' => [$outside->enrollment->id]])->assertSessionHasErrors('app');
        $this->put("{$base}/hoc-vien", ['training_group_id' => $group->id, 'enrollment_ids' => [$enrollment->id]])->assertSessionHasNoErrors();
        $this->assertSame($group->id, $enrollment->fresh()->training_group_id);
        $this->get($base)->assertOk()->assertSee('1 học viên · chưa có giáo viên phụ trách');
        $this->get('/giao-vien/khoa')->assertOk()->assertSee('1 lớp');
        $this->delete("{$base}/{$group->id}")->assertSessionHasErrors('app');

        // Chuyển khóa thì rời lớp cũ, lớp trống xóa được.
        $enrollment->fresh()->update(['training_course_id' => TrainingCourse::factory()->for($this->school, 'school')->create()->id]);
        $this->assertNull($enrollment->fresh()->training_group_id);
        $this->delete("{$base}/{$group->id}")->assertSessionHasNoErrors();

        $foreign = TrainingCourse::factory()->create();
        $this->get("/giao-vien/khoa/{$foreign->id}/lop")->assertNotFound();
        $this->post("/giao-vien/khoa/{$foreign->id}/lop", ['name' => 'Lớp 1'])->assertNotFound();
    }

    public function test_chip_run_assigns_notifies_and_records_attendance(): void
    {
        [$second] = $this->makeStudent();
        [$third] = $this->makeStudent();
        $this->login()->get('/giao-vien/to-chuc/chay-chip/tao')->assertOk();
        $this->post('/giao-vien/to-chuc/chay-chip', $this->eventForm(['capacity' => '']))->assertSessionHasErrors('capacity');
        $this->post('/giao-vien/to-chuc/chay-chip', $this->eventForm())->assertSessionHasNoErrors();
        $event = SchoolEvent::sole();
        $base = "/giao-vien/to-chuc/chay-chip/{$event->id}";

        // Một người vướng thì cả nhóm dừng.
        $busy = $this->makeSession(['starts_at' => $event->starts_at, 'ends_at' => $event->ends_at]);
        $busy->bookings()->create(['student_id' => $second->id, 'status' => 'confirmed']);
        $this->post("{$base}/hoc-vien", ['student_ids' => [$this->student->id, $second->id]])->assertSessionHasErrors('app');
        $this->assertSame(0, $event->entries()->count());
        $busy->update(['cancelled_at' => now()]);
        $this->post("{$base}/hoc-vien", ['student_ids' => [$this->student->id, $second->id, $third->id]])->assertSessionHasErrors('app');
        $this->post("{$base}/hoc-vien", ['student_ids' => [$this->student->id, $second->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('app_notifications', ['app_account_id' => $this->studentAccount->id, 'title' => 'Bạn có lịch buổi chạy chip']);
        $this->put($base, $this->eventForm(['capacity' => 1]))->assertSessionHasErrors('app');
        $this->put($base, $this->eventForm(['location' => 'Sân 2']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('app_notifications', ['app_account_id' => $this->studentAccount->id, 'title' => 'Đổi lịch buổi chạy chip']);

        [$a, $b] = $event->entries()->orderBy('id')->get()->all();
        $this->put("{$base}/ket-qua", ['results' => [$a->id => 'present']])->assertSessionHasErrors('app');
        $this->travelTo($event->fresh()->ends_at->addHour());
        $this->get('/giao-vien')->assertOk()->assertSee('Đợt 1 chưa ghi đủ kết quả');
        $this->get($base)->assertOk()->assertSee('Lưu kết quả');
        $this->put("{$base}/ket-qua", ['results' => [$a->id => 'passed']])->assertSessionHasErrors("results.{$a->id}");
        $this->put("{$base}/ket-qua", ['results' => [$a->id => 'present', $b->id => 'absent']])->assertSessionHasNoErrors();
        $this->assertSame('finished', $event->fresh()->state());
        $this->put("{$base}/ket-qua", ['results' => [$b->id => 'present']])->assertSessionHasErrors('app');
        $this->put("{$base}/ket-qua", ['results' => [$b->id => 'present'], 'edit_reason' => 'Điểm danh nhầm'])->assertSessionHasNoErrors();
        $this->assertSame(['present', 'Điểm danh nhầm'], [$b->fresh()->result, $b->fresh()->edit_reason]);
        $this->post("{$base}/huy", ['reason' => 'Thử'])->assertSessionHasErrors('app');
    }

    public function test_graduation_accepts_the_right_class_and_blocks_those_who_passed(): void
    {
        [$wrongClass] = $this->makeStudent(['license_class_code' => 'C1']);
        $old = $this->event(SchoolEventKind::Graduation, ['starts_at' => now()->subDays(9), 'ends_at' => now()->subDays(9)->addHours(2), 'finished_at' => now()]);
        $entry = $old->entries()->create(['student_id' => $this->student->id, 'result' => 'passed']);
        $event = $this->event(SchoolEventKind::Graduation);
        $base = "/giao-vien/to-chuc/thi-tot-nghiep/{$event->id}";

        $this->login()->post('/giao-vien/to-chuc/thi-tot-nghiep', $this->eventForm(['license_class_code' => 'A1']))->assertSessionHasErrors('license_class_code');
        $this->get($base)->assertOk()->assertSee('Đã đỗ tốt nghiệp');
        $this->post("{$base}/hoc-vien", ['student_ids' => [$this->student->id]])->assertSessionHasErrors('app');
        $this->post("{$base}/hoc-vien", ['student_ids' => [$wrongClass->id]])->assertSessionHasErrors('app');
        $entry->update(['result' => 'failed']);
        $this->post("{$base}/hoc-vien", ['student_ids' => [$this->student->id]])->assertSessionHasNoErrors();
        $this->get($base)->assertOk()->assertDontSee('chưa xếp được');

        $this->delete("{$base}/hoc-vien/{$event->entries()->sole()->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, $event->entries()->count());
        $this->post("{$base}/huy", ['reason' => 'Đổi kế hoạch'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $event->fresh()->state());
        $this->get('/giao-vien/to-chuc/thi-tot-nghiep?state=cancelled')->assertOk()->assertSee('Đợt 1');
    }

    public function test_events_of_other_schools_and_kinds_are_hidden(): void
    {
        $foreign = $this->event(SchoolEventKind::Chip, ['exam_school_id' => Teacher::factory()->create()->exam_school_id]);
        $chip = $this->event(SchoolEventKind::Chip);
        $this->login()->get("/giao-vien/to-chuc/chay-chip/{$foreign->id}")->assertNotFound();
        $this->post("/giao-vien/to-chuc/chay-chip/{$foreign->id}/huy", ['reason' => 'Thử'])->assertNotFound();
        $this->get("/giao-vien/to-chuc/thi-tot-nghiep/{$chip->id}")->assertNotFound();
        $this->get('/giao-vien/to-chuc/khac')->assertNotFound();
    }
}
