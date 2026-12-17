<?php

namespace Tests\Feature\App;

use App\Models\ExamEvent;
use App\Models\TrainingCourse;

class MilestonesTest extends AppTestCase
{
    /** @return array<string, array{0: string, 1: string}> key => [trạng thái, chi tiết], theo thứ tự hiển thị */
    private function milestones(): array
    {
        return collect($this->asStudent()->getJson('/v1/app/student/progress')->assertOk()->json('data.milestones'))
            ->mapWithKeys(fn (array $row): array => [$row['key'] => [$row['state'], $row['detail']]])->all();
    }

    /** @param array<string, mixed> $dates */
    private function course(array $dates): TrainingCourse
    {
        $course = TrainingCourse::factory()->for($this->school, 'school')->create($dates);
        $this->student->enrollment->update(['training_course_id' => $course->id]);

        return $course;
    }

    public function test_only_milestones_with_data_are_listed(): void
    {
        $this->assertSame(['theory', 'cabin', 'yard', 'road'], array_keys($this->milestones()));

        $this->student->enrollment->update(['requirements' => null]);
        $this->assertSame([], $this->milestones());
    }

    public function test_milestones_follow_the_course_schedule(): void
    {
        $this->travelTo('2027-02-10 09:00');
        // Trường này chạy DAT trước khi tập sân.
        $course = $this->course([
            'starts_on' => '2027-01-10', 'public_starts_on' => '2027-01-12', 'dat_starts_on' => '2027-02-10', 'basic_yard_on' => '2027-02-20', 'figure_yard_on' => '2027-03-01',
            'theory_test_on' => '2027-02-05', 'practice_test_on' => '2027-03-20', 'ends_on' => '2027-03-25', 'exam_expected_on' => '2027-04-10',
        ]);
        $rows = $this->milestones();

        $this->assertSame(['opening', 'theory', 'cabin', 'theory_test_on', 'road', 'yard', 'practice_test_on', 'completion', 'exam'], array_keys($rows));
        $this->assertSame(['done', 'Ngày 12/01/2027'], $rows['opening']);
        $this->assertSame(['current', 'Ngày 05/02/2027 · chờ trường xác nhận'], $rows['theory_test_on']);
        $this->assertSame('current', $rows['road'][0]);
        $this->assertSame('todo', $rows['yard'][0]);
        $this->assertStringStartsWith('Sân thô từ 20/02/2027 · Sa hình từ 01/03/2027 · 0/', $rows['yard'][1]);
        $this->assertSame(['todo', 'Bế giảng 25/03/2027'], $rows['completion']);
        $this->assertSame(['todo', 'Dự kiến 10/04/2027'], $rows['exam']);

        $course->update(['practice_test_on' => '2027-03-22']);
        $this->assertSame(['todo', 'Ngày 22/03/2027'], $this->milestones()['practice_test_on']);
        $course->update(['status' => 'cancelled']);
        $this->assertSame(['theory', 'cabin', 'yard', 'road'], array_keys($this->milestones()));
    }

    public function test_completion_date_in_the_future_is_not_done(): void
    {
        $this->course(['theory_test_on' => today()->subDays(3)]);
        $this->student->enrollment->update(['completed_at' => today()->addWeek()]);
        $this->assertSame(['todo', 'Dự kiến '.today()->addWeek()->format('d/m/Y')], $this->milestones()['completion']);

        $this->student->enrollment->update(['completed_at' => today()]);
        $rows = $this->milestones();
        $this->assertSame(['done', 'Ngày '.today()->format('d/m/Y')], $rows['completion']);
        $this->assertSame('done', $rows['theory_test_on'][0]);
    }

    public function test_exam_milestone_follows_the_real_exam(): void
    {
        $exam = ExamEvent::create(['exam_school_id' => $this->school->id, 'name' => 'Sát hạch', 'license_class_code' => 'B', 'starts_at' => now()->addDays(5), 'location' => 'Sân thi', 'status' => 'pending']);
        $registration = $exam->registrations()->create(['student_id' => $this->student->id]);
        $this->assertArrayNotHasKey('exam', $this->milestones());

        $exam->update(['status' => 'approved']);
        $this->assertSame(['current', 'Thi ngày '.$exam->starts_at->format('d/m/Y')], $this->milestones()['exam']);

        $exam->update(['status' => 'finished', 'starts_at' => now()->subDay()]);
        $this->assertStringEndsWith('chờ kết quả', $this->milestones()['exam'][1]);
        $registration->update(['results' => ['theory' => 'passed', 'yard' => 'failed', 'road' => null]]);
        $this->assertSame(['current', 'Chưa đạt, chờ lịch thi lại'], $this->milestones()['exam']);
        $registration->update(['results' => ['theory' => 'passed', 'yard' => 'passed', 'road' => 'passed']]);
        $this->assertSame('done', $this->milestones()['exam'][0]);
    }
}
