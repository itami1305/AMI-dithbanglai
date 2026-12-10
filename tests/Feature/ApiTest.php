<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\Question;
use App\Services\CriticalQuestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.key' => 'test-api-key']);
        $this->withToken('test-api-key');
    }

    public function test_seed_imports_defaults_once_and_keeps_edited_prices(): void
    {
        $this->assertSame(600, Question::count());
        $this->assertSame(3, Course::count());
        CoursePackage::query()->update(['amount' => 1000]);

        $this->seed();

        $this->assertSame(600, Question::count());
        $this->assertSame(3, Course::count());
        $this->assertSame(1000, CoursePackage::first()->amount);
    }

    public function test_critical_slugs_match_the_published_pages(): void
    {
        foreach (app(CriticalQuestions::class)->all() as $number => $question) {
            $this->assertSame($question['slug'], Question::find($number)->slug);
        }
    }

    public function test_site_classes_courses_and_prices(): void
    {
        $this->getJson('/v1/site')->assertOk()->assertJsonPath('data.hotline', config('site.hotline'))->assertHeader('ETag');
        $this->getJson('/v1/license-classes')->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('data.2.exam.structure.0.count', 13);
        $this->getJson('/v1/courses')->assertOk()->assertJsonPath('data.1.price_from.amount', 16900000);
        $this->getJson('/v1/courses/hang-b')->assertOk()
            ->assertJsonCount(3, 'data.packages')
            ->assertJsonPath('data.packages.1.price.amount', 19440000)
            ->assertJsonPath('data.packages.2.theme', 'dark');
    }

    public function test_question_sets_are_paginated_by_fifty(): void
    {
        $this->getJson('/v1/question-sets')->assertOk()
            ->assertJsonPath('data.0.total', 250)->assertJsonPath('data.0.critical_total', 20)
            ->assertJsonPath('data.2.total_pages', 12)->assertJsonPath('data.2.short_label', 'ô tô');

        $this->getJson('/v1/question-sets/oto/questions?page=2')->assertOk()
            ->assertJsonCount(50, 'data')->assertJsonPath('data.0.number', 51)->assertJsonPath('meta.total_pages', 12);
        $this->getJson('/v1/question-sets/oto/questions?critical=1&page=2')->assertOk()->assertJsonCount(10, 'data');
    }

    public function test_question_detail_batch_sitemap_and_image(): void
    {
        $this->getJson('/v1/questions/19?critical=1')->assertOk()
            ->assertJsonPath('data.critical_in', ['A1', 'B1', 'oto'])
            ->assertJsonPath('data.correct_index', 1)
            ->assertJsonPath('meta.navigation.position', 1)
            ->assertJsonPath('meta.navigation.previous', null)
            ->assertJsonPath('meta.navigation.next.number', 20);

        $this->getJson('/v1/questions?numbers=250,1')->assertOk()->assertJsonPath('data.0.number', 250)->assertJsonPath('data.1.number', 1);
        $this->getJson('/v1/questions/index')->assertOk()->assertJsonCount(600, 'data');
        $this->get('/v1/questions/301/image')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_every_class_gets_a_valid_exam(): void
    {
        foreach (config('quiz.classes') as $code => $class) {
            $questions = collect($this->postJson('/v1/exams', ['license_class' => $code])->assertOk()->json('data.questions'));

            $this->assertCount($class['total'], $questions->pluck('number')->unique(), $code);
            $this->assertCount(1, $questions->where('is_critical', true), $code);
        }
    }

    public function test_exam_schedules_use_current_school_data_and_can_be_filtered(): void
    {
        $school = ExamSchool::create(['code' => 'HN01', 'name' => 'Trường Hà Nội', 'province' => 'Hà Nội', 'address_detail' => 'Đường A']);
        ExamSchedule::create(['exam_school_id' => $school->id, 'date' => '2027-01-09', 'license_classes' => ['B', 'C1']]);
        $school->update(['name' => 'Trường mới', 'address_detail' => 'Đường B']);

        $this->getJson('/v1/exam-schedules?license_class=C1&month=2027-01&province=Hà Nội')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.center', 'Trường mới')
            ->assertJsonPath('data.0.address', 'Đường B')->assertJsonCount(1, 'meta.filters.provinces');
        $this->getJson('/v1/exam-schedules?province=Đà Nẵng')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_lead_is_stored_once_per_idempotency_key(): void
    {
        $headers = ['Idempotency-Key' => '3f2b8c1a-9d4e-4f6a-8b7c-1a2b3c4d5e6f'];
        $lead = ['name' => 'Khách thử', 'phone' => '0900000000', 'course_slug' => 'hang-b', 'source' => 'register'];

        $this->postJson('/v1/leads', $lead, $headers)->assertCreated();
        $this->postJson('/v1/leads', $lead, $headers)->assertOk();
        $this->postJson('/v1/leads', ['name' => 'Người khác'] + $lead, $headers)
            ->assertStatus(409)->assertJsonPath('error.code', 'idempotency_conflict');

        $this->assertSame(1, Lead::count());
    }

    public function test_errors_are_specific(): void
    {
        $cases = [
            '/v1/courses/khong-co' => [404, 'course_not_found'],
            '/v1/question-sets/xyz/questions' => [404, 'question_set_not_found'],
            '/v1/question-sets/oto/questions?page=13' => [404, 'page_out_of_range'],
            '/v1/question-sets/oto/questions?per_page=51' => [422, 'validation_failed'],
            '/v1/questions/999' => [404, 'question_not_found'],
            '/v1/questions/301?set=A1' => [404, 'question_not_in_set'],
            '/v1/questions?numbers='.implode(',', range(1, 101)) => [422, 'too_many_numbers'],
            '/v1/exam-schedules?month=12' => [422, 'validation_failed'],
            '/v1/khong-co' => [404, 'route_not_found'],
        ];

        foreach ($cases as $url => [$status, $code]) {
            $this->getJson($url)->assertStatus($status)->assertJsonPath('error.code', $code)
                ->assertJsonStructure(['error' => ['code', 'message', 'details', 'request_id']]);
        }

        $this->postJson('/v1/exams', ['license_class' => 'Z'])->assertStatus(404)->assertJsonPath('error.code', 'license_class_not_found');
        $this->postJson('/v1/leads', ['name' => 'A', 'phone' => 'abc', 'source' => 'modal'])
            ->assertStatus(422)->assertJsonPath('error.details.phone.0', 'Số điện thoại chưa đúng định dạng.');
    }

    public function test_database_failure_is_reported_without_internal_details(): void
    {
        Schema::drop('exam_schedules');

        $response = $this->getJson('/v1/exam-schedules')->assertStatus(500)->assertJsonPath('error.code', 'database_error');

        $this->assertStringContainsString('tải lịch thi', $response->json('error.message'));
        $this->assertStringNotContainsString('exam_schedules', $response->getContent());
    }

    public function test_key_is_required(): void
    {
        $this->withToken('sai')->getJson('/v1/site')->assertUnauthorized()->assertJsonPath('error.code', 'invalid_api_key');

        config(['api.key' => null]);
        $this->getJson('/v1/site')->assertStatus(503)->assertJsonPath('error.code', 'api_key_not_configured');
    }
}
