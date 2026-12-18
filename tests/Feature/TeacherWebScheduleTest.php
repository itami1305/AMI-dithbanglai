<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\TeacherPosition;
use App\Enums\TrainingType;
use App\Enums\VehicleStatus;
use App\Http\Middleware\EnsureTeacherWeb;
use App\Models\ExamEvent;
use App\Models\SessionReview;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Models\TrainingVehicle;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Feature\App\AppTestCase;

/** Lịch dạy, ca mẫu, kỳ sát hạch, báo cáo và hồ sơ trên trang /giao-vien. */
class TeacherWebScheduleTest extends AppTestCase
{
    private function login(bool $manager = false): static
    {
        $this->teacher->update(['position' => $manager ? TeacherPosition::Manager : TeacherPosition::Instructor]);

        $account = $this->teacherAccount->fresh();

        return $this->actingAs($account, 'teacher')->withSession([EnsureTeacherWeb::SESSION_KEY => EnsureTeacherWeb::mark($account->password)]);
    }

    /** @return array<string, mixed> */
    private function slot(array $changes = []): array
    {
        return $changes + ['type' => 'yard', 'content' => '', 'location' => 'Sân số 1', 'date' => today()->addDay()->toDateString(), 'start' => '08:00', 'end' => '10:00', 'capacity' => 2, 'cancel_hours' => 12, 'training_vehicle_id' => ''];
    }

    private function colleague(): Teacher
    {
        return Teacher::factory()->for($this->school, 'school')->create();
    }

    public function test_teacher_opens_fills_and_cancels_own_session(): void
    {
        [$second] = $this->makeStudent();
        $this->login()->get('/giao-vien/lich-day/khai-ca')->assertOk()->assertSee($this->student->name);
        $this->post('/giao-vien/lich-day', $this->slot(['modal' => 1, 'student_ids' => [$this->student->id]]))->assertSessionHasNoErrors();
        $session = $this->teacher->sessions()->sole();
        $this->assertSame([$this->student->id], $session->bookings()->where('status', BookingStatus::Confirmed)->pluck('student_id')->all());

        $this->post('/giao-vien/lich-day', $this->slot(['start' => '09:00', 'end' => '11:00']))->assertSessionHasErrors(['app' => 'Bạn đã có ca khác trùng khoảng giờ này.']);
        $this->post('/giao-vien/lich-day', $this->slot(['capacity' => 6]))->assertSessionHasErrors('capacity');

        $this->get("/giao-vien/lich-day/{$session->id}?modal=1")->assertOk()->assertSee($second->name)->assertDontSee($this->student->phone);
        $this->post("/giao-vien/lich-day/{$session->id}/hoc-vien", ['student_ids' => [$second->id]])->assertSessionHasNoErrors();
        $this->assertSame(2, $session->holdingBookings()->count());
        $this->get('/giao-vien/lich-day?type=yard&tuan='.today()->addDay()->toDateString())->assertOk()->assertSee('Sa hình · 2/2');
        $this->get('/giao-vien/lich-day?type=cabin&tuan='.today()->addDay()->toDateString())->assertOk()->assertDontSee('Sa hình · 2/2');

        $this->post("/giao-vien/lich-day/{$session->id}/huy", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/giao-vien/lich-day/{$session->id}/huy", ['reason' => 'Mưa lớn'])->assertSessionHasNoErrors();
        $this->assertNotNull($session->fresh()->cancelled_at);
    }

    public function test_teacher_confirms_rejects_and_records_bookings(): void
    {
        [$second] = $this->makeStudent();
        $session = $this->makeSession(['capacity' => 2]);
        $first = $session->bookings()->create(['student_id' => $this->student->id]);
        $other = $session->bookings()->create(['student_id' => $second->id]);
        $this->login()->get('/giao-vien')->assertOk()->assertSee('2 lượt đặt lịch chờ xác nhận')->assertSee(route('teacher.sessions.show', $session->id));
        $this->post("/giao-vien/luot-dat/{$first->id}/xac-nhan")->assertSessionHasNoErrors();
        $this->get("/giao-vien/luot-dat/{$other->id}")->assertOk()->assertSee('Từ chối lượt đặt');
        $this->post("/giao-vien/luot-dat/{$other->id}/tu-choi", ['reason' => 'Trùng lịch'])->assertSessionHasNoErrors();
        $this->assertSame([BookingStatus::Confirmed, BookingStatus::TeacherCancelled], [$first->fresh()->status, $other->fresh()->status]);
        $this->post("/giao-vien/luot-dat/{$first->id}/ket-qua", ['present' => 1, 'hours' => 2, 'km' => 10])->assertSessionHasErrors('app');

        $past = $this->pastBooking();
        $url = "/giao-vien/luot-dat/{$past->id}";
        $this->from($url)->followingRedirects()->post("{$url}/ket-qua", ['present' => 1, 'hours' => 2, 'km' => 900])->assertOk()->assertSee('Tôi đã kiểm tra, số liệu trên là đúng');
        $this->assertNull($past->fresh()->latestResult);
        $this->post("{$url}/ket-qua", ['present' => 1, 'hours' => 2, 'km' => 30])->assertSessionHasNoErrors();
        $this->post("{$url}/ket-qua", ['present' => 1, 'hours' => 2, 'km' => 35])->assertSessionHasErrors('app');
        $this->post("{$url}/ket-qua", ['present' => 1, 'hours' => 2, 'km' => 35, 'edit_reason' => 'Ghi nhầm'])->assertSessionHasNoErrors();
        $this->assertSame([2, 35.0], [$past->fresh()->latestResult->version, $past->fresh()->latestResult->km]);
        $this->get($url)->assertOk()->assertSee('Lý do sửa: Ghi nhầm');
    }

    public function test_class_attendance_marks_the_absent_and_finishes_the_session(): void
    {
        [$second] = $this->makeStudent();
        $session = $this->makeSession(['type' => TrainingType::Theory, 'capacity' => 30, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $here = $session->bookings()->create(['student_id' => $this->student->id, 'status' => 'confirmed']);
        $away = $session->bookings()->create(['student_id' => $second->id, 'status' => 'confirmed']);
        $this->login()->get("/giao-vien/lich-day/{$session->id}")->assertOk()->assertSee('Điểm danh cả lớp');
        $this->post("/giao-vien/lich-day/{$session->id}/diem-danh", ['hours' => 2, 'absent' => [$away->id]])->assertSessionHasNoErrors();
        $this->assertSame([BookingStatus::Completed, BookingStatus::Absent], [$here->fresh()->status, $away->fresh()->status]);
        $this->assertNotNull($session->fresh()->finished_at);

        $running = $this->makeSession(['starts_at' => now()->subMinutes(30), 'ends_at' => now()->addMinutes(30)]);
        $this->post("/giao-vien/lich-day/{$running->id}/ket-thuc")->assertSessionHasNoErrors();
        $this->assertNotNull($running->fresh()->finished_at);
        $this->post("/giao-vien/lich-day/{$running->id}/ket-thuc")->assertSessionHasErrors('app');
    }

    public function test_manager_reads_colleagues_sessions_but_only_the_owner_changes_them(): void
    {
        $colleague = $this->colleague();
        $session = TrainingSession::factory()->for($colleague)->create(['starts_at' => today()->addDay()->setTime(8, 0), 'ends_at' => today()->addDay()->setTime(10, 0)]);
        $booking = $session->bookings()->create(['student_id' => $this->student->id]);
        $outside = TrainingSession::factory()->create();
        $week = '/giao-vien/lich-day?tuan='.$session->starts_at->toDateString();

        $this->login()->get($week)->assertOk()->assertDontSee(route('teacher.sessions.show', $session->id));
        $this->get("/giao-vien/lich-day/{$session->id}")->assertNotFound();

        $this->login(true)->get($week)->assertOk()->assertSee(route('teacher.sessions.show', $session->id));
        $this->get("{$week}&teacher={$this->teacher->id}")->assertOk()->assertDontSee(route('teacher.sessions.show', $session->id));
        $this->get("/giao-vien/lich-day/{$session->id}")->assertOk()->assertSee($colleague->name)->assertDontSee('Xác nhận hủy ca');
        $this->get("/giao-vien/lich-day/{$outside->id}")->assertNotFound();
        foreach (["lich-day/{$session->id}/huy", "lich-day/{$session->id}/hoc-vien", "lich-day/{$session->id}/ket-thuc", "luot-dat/{$booking->id}/xac-nhan", "luot-dat/{$booking->id}/tu-choi"] as $path) {
            $this->post("/giao-vien/{$path}", ['reason' => 'Thử', 'student_ids' => [$this->student->id]])->assertNotFound();
        }
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_session_vehicle_must_be_usable_and_free(): void
    {
        $vehicle = TrainingVehicle::factory()->create(['exam_school_id' => $this->school->id]);
        $foreign = TrainingVehicle::factory()->create();
        TrainingSession::factory()->for($this->colleague())->create(['training_vehicle_id' => $vehicle->id, 'starts_at' => today()->addDay()->setTime(8, 0), 'ends_at' => today()->addDay()->setTime(10, 0)]);
        $this->login();
        $this->post('/giao-vien/lich-day', $this->slot(['training_vehicle_id' => $foreign->id]))->assertSessionHasErrors('app');
        $this->post('/giao-vien/lich-day', $this->slot(['training_vehicle_id' => $vehicle->id]))->assertSessionHasErrors(['app' => "Xe {$vehicle->plate} đã được dùng cho ca khác trùng giờ."]);
        $vehicle->update(['inspection_expires_on' => today()]);
        $this->post('/giao-vien/lich-day', $this->slot(['training_vehicle_id' => $vehicle->id, 'start' => '13:00', 'end' => '15:00']))->assertSessionHasErrors('app');
        $vehicle->update(['inspection_expires_on' => today()->addYear()]);
        $this->post('/giao-vien/lich-day', $this->slot(['training_vehicle_id' => $vehicle->id, 'start' => '13:00', 'end' => '15:00']))->assertSessionHasNoErrors();
        $this->assertSame($vehicle->id, $this->teacher->sessions()->sole()->training_vehicle_id);
        $this->asStudent()->getJson('/v1/app/student/sessions?date='.today()->addDay()->toDateString())->assertSuccessful()->assertSee($vehicle->plate);

        $vehicle->update(['status' => VehicleStatus::Maintenance]);
        $this->login()->post('/giao-vien/lich-day', $this->slot(['training_vehicle_id' => $vehicle->id, 'start' => '16:00', 'end' => '17:00']))->assertSessionHasErrors('app');
    }

    public function test_expired_teaching_permit_blocks_new_sessions_in_app_and_web(): void
    {
        $this->teacher->update(['teaching_permit_no' => 'GP-1', 'teaching_permit_expires_on' => today()]);
        $this->login()->post('/giao-vien/lich-day', $this->slot())->assertSessionHasErrors('app');
        $this->asTeacher()->postJson('/v1/app/teacher/sessions', array_diff_key($this->slot(), ['training_vehicle_id' => 0]))->assertConflict()->assertJsonPath('error.code', 'session_overlap');
        $this->teacher->update(['teaching_permit_expires_on' => today()->addDay()]);
        $this->login()->post('/giao-vien/lich-day', $this->slot())->assertSessionHasNoErrors();
    }

    public function test_weekly_templates_open_sessions_once_and_skip_conflicts(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 06:00')); // thứ Hai
        $monday = ['weekday' => 1, 'type' => 'yard', 'content' => '', 'location' => 'Sân 1', 'start' => '08:00', 'end' => '10:00', 'capacity' => 1, 'cancel_hours' => 12];
        $this->login()->post('/giao-vien/ca-mau/mo-ca', ['weeks' => 1])->assertSessionHasErrors('app');
        $this->post('/giao-vien/ca-mau', $monday)->assertSessionHasNoErrors();
        $this->post('/giao-vien/ca-mau', ['start' => '09:00', 'end' => '11:00'] + $monday)->assertSessionHasErrors('app');
        $this->post('/giao-vien/ca-mau', ['weekday' => 3] + $monday)->assertSessionHasNoErrors();
        $this->post('/giao-vien/ngay-nghi', ['day' => '2027-03-08', 'reason' => 'Việc nhà'])->assertSessionHasNoErrors();

        $this->post('/giao-vien/ca-mau/mo-ca', ['weeks' => 2])->assertSessionHas('status', 'Đã mở 3 ca.')->assertSessionHas('skipped', ['08:00 08/03: Bạn đã báo nghỉ ngày 08/03/2027.']);
        $this->assertSame(['2027-03-01', '2027-03-03', '2027-03-10'], $this->teacher->sessions()->orderBy('starts_at')->get()->map(fn ($session) => $session->starts_at->toDateString())->all());
        $this->post('/giao-vien/ca-mau/mo-ca', ['weeks' => 2])->assertSessionHas('status', 'Không có ca nào mới để mở.');
        $this->post('/giao-vien/ca-mau/mo-ca', ['weeks' => 5])->assertSessionHasErrors('weeks');
        $this->get('/giao-vien/ca-mau')->assertOk()->assertSee('Thứ Tư')->assertSee('08/03/2027');

        $foreign = $this->colleague()->sessionTemplates()->create($monday);
        $this->get("/giao-vien/ca-mau/{$foreign->id}")->assertNotFound();
        $this->put("/giao-vien/ca-mau/{$foreign->id}", $monday)->assertNotFound();
        $this->delete("/giao-vien/ca-mau/{$foreign->id}")->assertNotFound();
        $template = $this->teacher->sessionTemplates()->first();
        $this->put("/giao-vien/ca-mau/{$template->id}", ['location' => 'Sân 2'] + $monday)->assertSessionHasNoErrors();
        $this->assertSame('Sân 2', $template->fresh()->location);
        $this->delete("/giao-vien/ca-mau/{$template->id}")->assertSessionHasNoErrors();
        $this->delete('/giao-vien/ngay-nghi/'.$this->teacher->daysOff()->sole()->id)->assertSessionHasNoErrors();
        $this->assertSame([1, 0, 3], [$this->teacher->sessionTemplates()->count(), $this->teacher->daysOff()->count(), $this->teacher->sessions()->count()]);
    }

    public function test_teacher_proposes_an_exam_and_adds_only_eligible_students(): void
    {
        $body = ['name' => 'Sát hạch B đợt 1', 'license_class_code' => 'B', 'date' => today()->addMonth()->toDateString(), 'time' => '07:30', 'location' => 'Trung tâm 1'];
        $this->login()->post('/giao-vien/ky-thi', ['license_class_code' => 'C1'] + $body)->assertSessionHasErrors('license_class_code');
        $this->post('/giao-vien/ky-thi', $body)->assertSessionHasNoErrors();
        $exam = ExamEvent::sole();
        $this->get("/giao-vien/ky-thi/{$exam->id}")->assertOk()->assertSee('Chưa lập học phí');
        $this->post("/giao-vien/ky-thi/{$exam->id}/hoc-vien", ['student_id' => $this->student->id])->assertSessionHasErrors('app');
        $this->completeVolume($this->student);
        $this->setPaidTuition($this->student);
        $this->post("/giao-vien/ky-thi/{$exam->id}/hoc-vien", ['student_id' => $this->student->id])->assertSessionHasNoErrors();

        $exam->update(['status' => 'approved']);
        [$second] = $this->makeStudent();
        $this->post("/giao-vien/ky-thi/{$exam->id}/hoc-vien", ['student_id' => $second->id])->assertSessionHasErrors('app');
        $this->get('/giao-vien/ket-qua-thi')->assertOk()->assertDontSee($this->student->name);
        $exam->update(['starts_at' => now()->subDay(), 'status' => 'finished']);
        $exam->registrations()->sole()->update(['results' => ['theory' => 'passed', 'yard' => 'passed', 'road' => 'passed']]);
        $this->get('/giao-vien/ket-qua-thi?q='.urlencode($this->student->name))->assertOk()->assertSee('Đỗ');

        $foreign = ExamEvent::create(['exam_school_id' => Teacher::factory()->create()->exam_school_id, 'name' => 'Kỳ thi trường khác', 'license_class_code' => 'B', 'starts_at' => now()->addMonth(), 'location' => 'X']);
        $this->get("/giao-vien/ky-thi/{$foreign->id}")->assertNotFound();
        $this->get('/giao-vien/ky-thi')->assertOk()->assertDontSee('Kỳ thi trường khác');
    }

    public function test_reports_follow_the_role_and_export_the_same_rows(): void
    {
        $this->teacher->update(['name' => '=Nguyễn Văn Công Thức']);
        $colleague = $this->colleague();
        $booking = $this->pastBooking();
        $booking->results()->create(['version' => 1, 'present' => true, 'hours' => 2, 'km' => 42]);
        $booking->update(['status' => BookingStatus::Completed]);
        $range = '?from='.now()->subDays(2)->toDateString().'&to='.today()->toDateString();

        $this->login()->get('/giao-vien/bao-cao'.$range)->assertOk()->assertSee('42')->assertDontSee($colleague->name);
        $this->get('/giao-vien/bao-cao?tab=courses')->assertForbidden();
        $this->get('/giao-vien/bao-cao/tai-ve?tab=exams')->assertForbidden();
        $this->get('/giao-vien/bao-cao?tab=khac')->assertNotFound();

        $this->login(true)->get('/giao-vien/bao-cao'.$range)->assertOk()->assertSee($colleague->name);
        $this->get('/giao-vien/bao-cao?tab=courses')->assertOk();
        $this->get('/giao-vien/bao-cao?tab=exams')->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'bc');
        file_put_contents($file, $this->get('/giao-vien/bao-cao/tai-ve'.$range)->assertOk()->streamedContent());
        $rows = collect(IOFactory::createReader('Xlsx')->load($file)->getActiveSheet()->toArray(null, false, false));
        unlink($file);
        $row = $rows->firstWhere(0, '=Nguyễn Văn Công Thức');
        $this->assertEquals([1, 2, 1, 0, 42, 0], array_slice($row, 1, 6));
    }

    public function test_profile_and_reviews_hide_the_student_and_accept_a_report(): void
    {
        $booking = $this->pastBooking();
        $review = SessionReview::create(['session_booking_id' => $booking->id, 'teacher_id' => $this->teacher->id, 'stars' => 2, 'criteria' => [], 'comment' => 'Thầy đến muộn']);
        $this->login()->get('/giao-vien/danh-gia')->assertOk()->assertSee('Thầy đến muộn')->assertDontSee($this->student->name);
        $this->get("/giao-vien/danh-gia/{$review->id}/bao-cao")->assertOk()->assertDontSee($this->student->name);
        $this->post("/giao-vien/danh-gia/{$review->id}/bao-cao", ['reason' => 'Buổi đó tôi đến đúng giờ'])->assertSessionHasNoErrors();
        $this->assertNotNull($review->fresh()->reported_at);

        $this->get('/giao-vien/ho-so')->assertOk();
        $this->put('/giao-vien/ho-so', ['email' => 'gv@example.test', 'training_ground' => 'Bãi 2', 'teaching_permit_no' => 'TU-KHAI', 'position' => 'manager'])->assertSessionHasNoErrors();
        $teacher = $this->teacher->fresh();
        $this->assertSame(['gv@example.test', 'Bãi 2', null, TeacherPosition::Instructor], [$teacher->email, $teacher->training_ground, $teacher->teaching_permit_no, $teacher->position]);

        $foreign = SessionReview::create(['session_booking_id' => TrainingSession::factory()->create()->bookings()->create(['student_id' => $this->student->id])->id, 'teacher_id' => $this->colleague()->id, 'stars' => 1, 'criteria' => []]);
        $this->get("/giao-vien/danh-gia/{$foreign->id}/bao-cao")->assertNotFound();
        $this->post("/giao-vien/danh-gia/{$foreign->id}/bao-cao", ['reason' => 'Thử'])->assertNotFound();
    }
}
