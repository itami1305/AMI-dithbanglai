<?php

namespace Tests\Feature\App;

use App\Enums\TrainingProgram;
use App\Enums\VolumeState;
use App\Models\AdminUser;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TrainingCourse;
use App\Models\TrainingRuleSet;
use App\Services\App\TrainingRules;
use App\Services\App\TrainingVolume;
use Illuminate\Support\Carbon;
use LogicException;

class TrainingRulesTest extends AppTestCase
{
    private function asAdmin(): static
    {
        return $this->actingAs(AdminUser::query()->firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Quản trị', 'password' => 'long-secret-password', 'is_active' => true]), 'admin');
    }

    private function course(string $startsOn, string $program = 'B-MT'): TrainingCourse
    {
        return TrainingCourse::factory()->for($this->school, 'school')->create(['program' => $program, 'license_class_code' => TrainingProgram::from($program)->licenseClass(), 'starts_on' => $startsOn, 'ends_on' => null]);
    }

    private function enroll(Student $student, ?TrainingCourse $course, string $class = 'B', ?string $program = null): Enrollment
    {
        $this->asAdmin()->put("/admin/students/{$student->id}/app/enrollment", [
            'exam_school_id' => $this->school->id, 'license_class_code' => $class, 'training_course_id' => $course?->id, 'program' => $program, 'status' => 'studying',
        ])->assertSessionHasNoErrors();

        return $student->enrollment()->firstOrFail();
    }

    /** @return array<string, int|float> */
    private function targets(Enrollment $enrollment): array
    {
        return array_filter(array_column($enrollment->requirements, 'target', 'key'));
    }

    public function test_seeded_sets_hold_the_legal_minimums(): void
    {
        $set = app(TrainingRules::class)->on(Carbon::parse('2026-07-01'));
        $expected = [
            'A1' => [9, 3, null], 'A' => [20, 12, null], 'B1' => [36, 8, 60], 'B-AT' => [136, 60, 950], 'B-MT' => [152, 76, 1050], 'C1' => [152, 85, 1050],
            'B>C1' => [20, 9, 120], 'C1>D1' => [24, 14, 190], 'B>C' => [40, 17, 240], 'D>CE' => [40, 17, 240], 'D>DE' => [40, 27, 380], 'C>D' => [48, 27, 380],
        ];
        foreach ($expected as $program => $minimum) {
            $this->assertEquals($minimum, array_values($set->minimum(TrainingProgram::from($program))), $program);
        }
        foreach (TrainingProgram::cases() as $program) {
            $this->assertTrue($set->covers($program), $program->value);
        }
        $old = app(TrainingRules::class)->on(Carbon::parse('2026-06-30'));
        $this->assertSame('2025-09-01', $old->effective_from->toDateString());
        $this->assertEquals([1100, 1000], [$old->minimum(TrainingProgram::BManual)['practice_km'], $old->minimum(TrainingProgram::BAutomatic)['practice_km']]);
        $this->assertFalse($old->covers(TrainingProgram::DToCE));
    }

    public function test_cabin_label_is_renamed_in_rules_and_student_records(): void
    {
        $migration = require glob(database_path('migrations/*_rename_cabin_training_label.php'))[0];
        $enrollment = $this->enroll($this->student, $this->course('2026-12-20'));
        $targets = $this->targets($enrollment);
        $labels = fn (): array => [
            array_column(app(TrainingRules::class)->current()->fresh()->metrics, 'label', 'key')['cabin_hours'],
            array_column($enrollment->fresh()->requirements, 'label', 'key')['cabin_hours'],
        ];
        $migration->down();
        $this->assertSame(['Cabin mô phỏng', 'Cabin mô phỏng'], $labels());

        $migration->up();
        $this->assertSame(['Cabin học lái', 'Cabin học lái'], $labels());
        $this->assertEquals($targets, $this->targets($enrollment->fresh()));
    }

    public function test_new_law_applies_to_new_students_and_keeps_old_ones(): void
    {
        $old = $this->enroll($this->student, $this->course('2026-12-20'));
        $this->assertEquals(['theory_hours' => 152, 'yard_hours' => 34, 'yard_km' => 240, 'road_hours' => 40, 'road_km' => 810, 'cabin_hours' => 2], $this->targets($old));
        $current = app(TrainingRules::class)->current();

        $this->post("/admin/training-rules/{$current->id}/copy")->assertRedirect(route('admin.training-rules.index'));
        $draft = TrainingRuleSet::query()->latest('id')->firstOrFail();
        $body = $draft->only(['name', 'document_no', 'metrics', 'limits', 'targets']) + ['effective_from' => '2027-01-01'];
        $body['targets']['B-MT']['road_km'] = 900;
        $body['metrics'][] = ['key' => '', 'label' => 'Tình huống khẩn cấp', 'unit' => 'giờ', 'ratio' => 100, 'moto_ratio' => null];
        $this->put("/admin/training-rules/{$draft->id}", $body)->assertSessionHasNoErrors();
        $body['metrics'] = $draft->fresh()->metrics;
        $body['targets']['B-MT']['tinh_huong_khan_cap_gio'] = 3;
        $this->put("/admin/training-rules/{$draft->id}", $body)->assertSessionHasNoErrors();
        $this->get("/admin/training-rules/{$draft->id}/edit")->assertOk()->assertSee('Km DAT trên đường: 810 km → 900 km')->assertSee('Tình huống khẩn cấp: không có → 3 giờ');

        // Bản nháp chưa có tác dụng.
        $this->assertTrue(app(TrainingRules::class)->on(Carbon::parse('2027-02-01'))->is($current));
        $this->put("/admin/training-rules/{$draft->id}/publish")->assertSessionHasNoErrors();

        $this->assertSame(810, $this->targets($old->fresh())['road_km']);
        [$newcomer] = $this->makeStudent();
        $new = $this->enroll($newcomer, $this->course('2027-01-05'));
        $this->assertSame([$draft->id, 900, 3], [$new->training_rule_set_id, $this->targets($new)['road_km'], $this->targets($new)['tinh_huong_khan_cap_gio']]);
        // Lưu lại ghi danh cũ không làm đổi bản chụp.
        $this->assertSame(810, $this->targets($this->enroll($this->student, $old->trainingCourse))['road_km']);
        $this->asStudent()->getJson('/v1/app/student/progress')->assertJsonMissing(['key' => 'tinh_huong_khan_cap_gio']);
    }

    public function test_published_set_is_locked(): void
    {
        $set = app(TrainingRules::class)->current();
        $body = $set->only(['name', 'document_no', 'metrics', 'limits', 'targets']) + ['effective_from' => '2027-01-01'];
        $this->asAdmin()->put("/admin/training-rules/{$set->id}", $body)->assertSessionHasErrors('app');
        $this->delete("/admin/training-rules/{$set->id}")->assertSessionHasErrors('app');
        $this->put("/admin/training-rules/{$set->id}/publish")->assertSessionHasErrors('app');
        $this->expectException(LogicException::class);
        $set->update(['name' => 'Sửa lén']);
    }

    public function test_moving_students_needs_a_reason_and_keeps_higher_school_targets(): void
    {
        $enrollment = $this->enroll($this->student, $this->course('2027-03-01'));
        $this->put("/admin/students/{$this->student->id}/app/volume", ['target' => ['road_km' => 1000] + $this->targets($enrollment)])->assertSessionHasNoErrors();
        $targets = app(TrainingRules::class)->current()->targets;
        $targets['B-MT'] = ['road_km' => 900, 'yard_km' => 300] + $targets['B-MT'];
        $set = TrainingRuleSet::factory()->published()->create(['effective_from' => '2027-02-01', 'targets' => $targets]);

        $this->get('/admin/training-rules/review')->assertOk()->assertSee($this->student->name)->assertSee('thuộc bộ khác');
        $this->get("/admin/training-rules/{$set->id}/edit")->assertOk()->assertSee($this->student->name);
        $url = "/admin/training-rules/{$set->id}/move";
        $this->put($url, ['enrollments' => [$enrollment->id]])->assertSessionHasErrors('reason');
        $this->put($url, ['enrollments' => [$enrollment->id], 'reason' => 'Sở yêu cầu'])->assertSessionHasNoErrors();
        $moved = $enrollment->fresh();
        $this->assertSame([$set->id, 1000, 300, 'Sở yêu cầu'], [$moved->training_rule_set_id, $this->targets($moved)['road_km'], $this->targets($moved)['yard_km'], $moved->rule_move_reason]);
        $this->assertSame(0, app(TrainingRules::class)->needingReview()->count());
    }

    public function test_school_target_cannot_go_below_the_law_and_official_numbers_need_a_source(): void
    {
        $url = "/admin/students/{$this->student->id}/app/volume";
        $targets = $this->targets($this->student->enrollment);
        $this->asAdmin()->put($url, ['target' => ['road_km' => 809] + $targets])->assertSessionHasErrors('target.road_km');
        $this->put($url, ['target' => $targets, 'official' => ['road_km' => 700]])->assertSessionHasErrors(['official_checked_on', 'official_source']);
        $this->put($url, ['target' => $targets, 'official' => ['road_km' => 700.5, 'night_hours' => 3], 'official_checked_on' => today()->toDateString(), 'official_source' => 'Trường'])->assertSessionHasNoErrors();
        $this->assertSame(['road_km' => 700.5, 'night_hours' => 3], collect($this->student->enrollment->fresh()->official)->sortDesc()->all());
        $this->get("/admin/students/{$this->student->id}/app")->assertOk()->assertSee('Sắp đủ')->assertSee('Chỉ theo dõi');
        $this->pastBooking();
        $this->asTeacher()->getJson('/v1/app/teacher/students')->assertOk()->assertJsonPath('data.0.state', 'short')->assertJsonPath('data.0.parts.4.state_label', 'Sắp đủ');
    }

    public function test_volume_states_follow_the_required_ratio(): void
    {
        $volume = app(TrainingVolume::class);
        $state = function (array $official) use ($volume): VolumeState {
            $this->student->enrollment->update(['official' => $official]);

            return $volume->evaluate($this->student->refresh())['state'];
        };
        // Lý thuyết 70%, km sân 50%, giờ đường 50%; các chỉ tiêu khác 100%.
        $enough = ['theory_hours' => 106.4, 'yard_hours' => 34, 'yard_km' => 120, 'road_hours' => 20, 'road_km' => 810, 'cabin_hours' => 2];
        $this->assertSame(VolumeState::Enough, $state($enough));
        $this->assertSame(VolumeState::Near, $state(['road_km' => 809.9] + $enough));
        $this->assertSame(VolumeState::Near, $state(['theory_hours' => 91] + $enough));
        $this->assertSame(VolumeState::Short, $state(['yard_km' => 60] + $enough));

        // Số giáo viên ghi đủ nhưng chưa đối chiếu thì chưa được tính là đủ.
        $this->pastBooking()->results()->create(['version' => 1, 'present' => true, 'hours' => 34, 'km' => 0]);
        $this->assertSame(VolumeState::Unchecked, $state(array_diff_key($enough, ['yard_hours' => 0])));
    }

    public function test_records_from_before_the_rules_are_listed_but_not_changed(): void
    {
        $legacy = [['key' => 'yard_km', 'label' => 'Km sân tập', 'unit' => 'km', 'law' => null, 'target' => 20, 'ratio' => 100]];
        $this->student->enrollment->update(['program' => null, 'training_rule_set_id' => null, 'requirements' => $legacy]);
        $this->asAdmin()->get('/admin/training-rules/review')->assertOk()->assertSee($this->student->name)->assertSee('thấp hơn mức luật từ 240 km');
        $this->assertSame(20, $this->enroll($this->student, null)->requirements[0]['target']);
        $this->assertSame(VolumeState::Unset, app(TrainingVolume::class)->evaluate($this->student->refresh())['state']);
        $this->assertSame(240, $this->targets($this->enroll($this->student, null, 'B', 'B-AT'))['yard_km']);
        $this->get('/admin/training-rules/review')->assertDontSee($this->student->name);
        $this->put("/admin/students/{$this->student->id}/app/enrollment", ['exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'program' => 'C1', 'status' => 'studying'])->assertSessionHasErrors('program');
    }

    public function test_abnormal_session_needs_confirmation(): void
    {
        $booking = $this->pastBooking();
        $booking->session->update(['type' => 'road']);
        $url = "/v1/app/teacher/bookings/{$booking->id}/results";
        $this->asTeacher()->postJson($url, ['present' => true, 'hours' => 5, 'km' => 100])->assertUnprocessable()->assertJsonPath('error.code', 'abnormal_result')
            ->assertJsonPath('error.details.confirm_abnormal.0', 'Buổi 5 giờ, quá 4 giờ của một phiên DAT.');
        $this->postJson($url, ['present' => true, 'hours' => 1, 'km' => 120])->assertUnprocessable();
        $this->assertDatabaseCount('booking_results', 0);
        $this->postJson($url, ['present' => true, 'hours' => 5, 'km' => 100, 'confirm_abnormal' => true])->assertOk();
    }
}
