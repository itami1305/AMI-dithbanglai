<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ExamEventStatus;
use App\Enums\LeadStatus;
use App\Enums\SchoolEventKind;
use App\Enums\TeacherStatus;
use App\Enums\TrainingCourseStatus;
use App\Enums\TrainingType;
use App\Enums\VehicleStatus;
use App\Enums\VolumeState;
use App\Http\Middleware\EnsureTeacherWeb;
use App\Models\Enrollment;
use App\Models\ExamEvent;
use App\Models\ExamRegistration;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\MockExam;
use App\Models\SchoolEvent;
use App\Models\SessionBooking;
use App\Models\SessionReview;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Models\TrainingVehicle;
use App\Services\App\TrainingVolume;
use BackedEnum;
use Database\Seeders\LicenseClassSeeder;
use Database\Seeders\QuestionSeeder;
use Database\Seeders\SchoolDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(10, 20));
        Storage::fake(StudentDocument::DISK);
        $this->seed([LicenseClassSeeder::class, QuestionSeeder::class, SchoolDemoSeeder::class]);
    }

    public function test_every_status_is_visible_and_only_in_the_test_school(): void
    {
        $this->assertStates(TeacherStatus::cases(), Teacher::pluck('status'));
        $this->assertStates(VehicleStatus::cases(), TrainingVehicle::pluck('status'));
        $this->assertStates(TrainingCourseStatus::cases(), TrainingCourse::pluck('status'));
        $this->assertStates(BookingStatus::cases(), SessionBooking::pluck('status'));
        $this->assertStates(TrainingType::cases(), TrainingSession::pluck('type'));
        $this->assertStates(ExamEventStatus::cases(), ExamEvent::pluck('status'));
        $this->assertStates(LeadStatus::cases(), Lead::pluck('status'));
        $this->assertStates(array_keys(Enrollment::STATUSES), Enrollment::pluck('status'));
        $this->assertStates(array_keys(StudentDocument::STATUSES), StudentDocument::pluck('status'));
        $this->assertStates(['upcoming', 'in_progress', 'finished', 'cancelled'], TrainingSession::all()->map->state());
        $this->assertStates(['passed', 'failed', 'waiting'], ExamRegistration::all()->map->outcome());
        $this->assertStates([1, 2, 3, 4, 5], SessionReview::pluck('stars'));
        $this->assertStates(VolumeState::cases(), Student::with('enrollment')->get()->map(fn (Student $student) => app(TrainingVolume::class)->evaluate($student)['state']));
        foreach (SchoolEventKind::cases() as $kind) {
            $events = SchoolEvent::where('kind', $kind)->with('entries')->get();
            $this->assertStates(array_keys(SchoolEvent::STATES), $events->map->state());
            $this->assertStates(array_keys($kind->results()), $events->flatMap->entries->pluck('result')->filter());
        }
        $submitted = MockExam::whereNotNull('submitted_at')->orderBy('id')->get();
        $this->assertSame([true, false, false], $submitted->pluck('passed')->all());
        $this->assertSame([false, false, true], $submitted->pluck('critical_failed')->all());
        $this->assertSame(1, MockExam::whereNull('submitted_at')->count());

        $school = ExamSchool::where('name', SchoolDemoSeeder::SCHOOL)->sole();
        $this->assertSame([$school->id], Enrollment::distinct()->pluck('exam_school_id')->all());
        $this->assertSame([$school->id], TrainingCourse::distinct()->pluck('exam_school_id')->all());
    }

    public function test_lessons_never_overlap_for_a_teacher_or_a_student(): void
    {
        foreach (TrainingSession::notCancelled()->get() as $session) {
            $others = fn () => TrainingSession::notCancelled()->whereKeyNot($session->id)->overlapping($session->starts_at, $session->ends_at);
            $students = $session->holdingBookings()->pluck('student_id');

            $this->assertFalse($others()->where('teacher_id', $session->teacher_id)->exists(), $session->timeLabel());
            $this->assertFalse($others()->whereHas('holdingBookings', fn ($query) => $query->whereIn('student_id', $students))->exists(), $session->timeLabel());
            $this->assertLessThanOrEqual($session->capacity, $students->count());
        }
    }

    public function test_running_again_changes_nothing(): void
    {
        $count = fn (): array => array_map(fn (string $table): int => DB::table($table)->count(), ['students', 'teachers', 'training_sessions', 'session_bookings', 'school_events', 'leads', 'app_notifications']);
        $before = $count();

        $this->seed(SchoolDemoSeeder::class);

        $this->assertSame($before, $count());
    }

    public function test_the_manager_can_open_every_page_with_this_data(): void
    {
        $account = ExamSchool::where('name', SchoolDemoSeeder::SCHOOL)->sole()->managers()->sole()->account;
        $this->actingAs($account, 'teacher')->withSession([EnsureTeacherWeb::SESSION_KEY => EnsureTeacherWeb::mark($account->password)]);

        $urls = collect(Route::getRoutes()->getRoutesByName())
            ->filter(fn ($route, string $name): bool => str_starts_with($name, 'teacher.') && in_array('GET', $route->methods(), true) && $route->parameterNames() === [] && ! str_contains($name, 'login'))
            ->keys()->map(fn (string $name): string => route($name))
            ->concat(array_map(fn (SchoolEventKind $kind): string => route('teacher.events.index', $kind->value), SchoolEventKind::cases()));
        $this->assertGreaterThan(12, $urls->count());

        foreach ($urls as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->getStatusCode(), $url);
            $response->assertSessionMissing('system_error');
        }
    }

    /**
     * @param  array<int, mixed>  $expected
     * @param  Collection<int, mixed>  $actual
     */
    private function assertStates(array $expected, Collection $actual): void
    {
        $value = fn (mixed $state): string => (string) ($state instanceof BackedEnum ? $state->value : $state);

        $this->assertSame([], array_values(array_diff(array_map($value, $expected), $actual->toBase()->map($value)->unique()->all())), 'Thiếu trạng thái');
    }
}
