<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\AdminUser;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\LicenseClass;
use Database\Seeders\ExamSchoolSeeder;
use Database\Seeders\LeadSeeder;
use Database\Seeders\LicenseClassSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExamSchoolEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private function licenseClass(string $code): LicenseClass
    {
        // Test khác có thể đã nạp sẵn hạng bằng cho cả tiến trình (DatabaseSeeder), nên ghi đè thay vì tạo trùng.
        return LicenseClass::updateOrCreate(['code' => $code], [
            'name' => "Hạng {$code}", 'description' => '-', 'question_set_code' => $code,
            'total' => 30, 'minutes' => 20, 'pass_score' => 26, 'critical_count' => 1, 'structure' => [], 'sort_order' => 0,
        ]);
    }

    private function admin(): AdminUser
    {
        return AdminUser::create(['name' => 'Kiểm định', 'email' => 'verify@example.test', 'password' => 'password-long', 'is_active' => true]);
    }

    public function test_training_eligibility_requires_active_status_valid_licence_and_classes(): void
    {
        $class = $this->licenseClass('B');
        $eligible = ExamSchool::factory()->licensed()->create();
        $eligible->licenseClasses()->attach($class);
        $noClasses = ExamSchool::factory()->licensed()->create();
        $expired = ExamSchool::factory()->licensed()->create(['training_license_expires_at' => today()->subDay()]);
        $expired->licenseClasses()->attach($class);
        $suspended = ExamSchool::factory()->licensed()->create(['status' => SchoolStatus::Suspended]);
        $suspended->licenseClasses()->attach($class);
        $unlicensed = ExamSchool::factory()->create();
        $unlicensed->licenseClasses()->attach($class);
        $noExpiry = ExamSchool::factory()->licensed()->create(['training_license_expires_at' => null]);
        $noExpiry->licenseClasses()->attach($class);

        $this->assertSame([], $eligible->trainingIssues());
        $this->assertSame(['Chưa khai báo hạng được đào tạo'], $noClasses->trainingIssues());
        $this->assertSame(['Giấy phép đào tạo hết hạn từ '.today()->subDay()->format('d/m/Y')], $expired->fresh()->trainingIssues());
        $this->assertSame(['Tạm đình chỉ'], $suspended->fresh()->trainingIssues());
        $this->assertSame(['Chưa có số giấy phép đào tạo'], $unlicensed->fresh()->trainingIssues());

        $this->assertEqualsCanonicalizing(
            [$eligible->id, $noExpiry->id],
            ExamSchool::query()->eligibleToTrain()->pluck('id')->all(),
        );
    }

    public function test_exam_centre_is_judged_on_its_certificate_and_warns_before_expiry(): void
    {
        $centre = ExamSchool::factory()->examCenter()->create(['exam_center_cert_expires_at' => today()->addDays(10)]);
        $both = ExamSchool::factory()->licensed()->create(['type' => SchoolType::Both]);
        $both->licenseClasses()->attach($this->licenseClass('C'));

        $this->assertSame([], $centre->eligibilityIssues());
        $this->assertSame(['Giấy chứng nhận sát hạch hết hạn '.today()->addDays(10)->format('d/m/Y')], $centre->expiryWarnings());
        $this->assertSame(['Chưa có giấy chứng nhận trung tâm sát hạch'], $both->fresh()->eligibilityIssues());
        $this->assertTrue($both->fresh()->isEligibleToTrain());
        $this->assertFalse(ExamSchool::query()->eligibleToTrain()->whereKey($centre->id)->exists());
    }

    public function test_admin_saves_licensing_data_scan_and_verification(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $classes = [$this->licenseClass('B'), $this->licenseClass('C1')];

        $this->actingAs($admin, 'admin')->post(route('admin.schools.store'), [
            'name' => 'Trường lái Minh Châu', 'type' => 'training', 'status' => 'active',
            'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Thôn 2',
            'tax_code' => '0101234567', 'legal_name' => 'Công ty CP Minh Châu',
            'training_license_no' => 'GP-123', 'training_license_issued_at' => today()->subYear()->toDateString(),
            'training_license_expires_at' => today()->addYears(2)->toDateString(), 'training_capacity' => 800,
            'license_classes' => [$classes[0]->id, $classes[1]->id],
            'training_license_file' => UploadedFile::fake()->create('giay-phep.pdf', 200, 'application/pdf'),
            'yard_area' => 12000, 'yard_ownership' => 'owned', 'practice_vehicle_count' => 20, 'has_dat' => '1',
            'verified' => '1', 'modal' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $school = ExamSchool::sole();
        $this->assertSame('TT0001', $school->code);
        $this->assertTrue($school->isEligibleToTrain());
        $this->assertSame(['B', 'C1'], $school->licenseClasses->pluck('code')->all());
        $this->assertSame($admin->id, $school->verified_by);
        $this->assertNotNull($school->verified_at);
        $this->assertTrue($school->has_dat);
        Storage::disk('local')->assertExists($school->training_license_file);

        $this->get(route('admin.schools.edit', $school))->assertOk()->assertSee('Đủ điều kiện đào tạo lái xe')->assertSee('Kiểm định');
        $this->get(route('admin.schools.file', [$school, 'training_license_file']))->assertOk();
        $this->get(route('admin.schools.file', [$school, 'exam_center_cert_file']))->assertNotFound();
        $this->get(route('admin.schools.index', ['eligibility' => 'eligible']))->assertOk()->assertSee('Trường lái Minh Châu');
        $this->get(route('admin.schools.index', ['eligibility' => 'ineligible']))->assertOk()->assertDontSee('Trường lái Minh Châu');

        $path = $school->training_license_file;
        $this->put(route('admin.schools.update', $school), [
            'code' => 'HACKED', 'name' => 'Trường lái Minh Châu', 'type' => 'training', 'status' => 'revoked',
            'province_code' => '11', 'address_detail' => 'Thôn 2', 'remove_training_license_file' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.schools.index'));

        $school->refresh();
        $this->assertSame('TT0001', $school->code);
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($school->training_license_file);
        $this->assertNull($school->verified_at);
        $this->assertSame([], $school->licenseClasses->all());
        $this->assertFalse($school->isEligibleToTrain());
    }

    public function test_store_rejects_invalid_licensing_data(): void
    {
        $this->actingAs($this->admin(), 'admin')->post(route('admin.schools.store'), [
            'name' => 'Trường X', 'type' => 'unknown', 'status' => 'active',
            'province_code' => '11', 'address_detail' => 'Số 1', 'tax_code' => '12345',
            'training_license_issued_at' => '2026-06-01', 'training_license_expires_at' => '2026-01-01',
            'license_classes' => [999], 'exam_center_grade' => 5,
            'training_license_file' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors([
            'type', 'tax_code', 'training_license_expires_at', 'license_classes.0', 'exam_center_grade', 'training_license_file',
        ]);

        $this->assertDatabaseCount('exam_schools', 0);
    }

    public function test_generated_codes_continue_after_the_highest_existing_one(): void
    {
        ExamSchool::factory()->create(['code' => 'TT0009']);
        ExamSchool::factory()->create(['code' => 'HN01']);

        $this->assertSame('TT0010', ExamSchool::factory()->create(['code' => null])->code);
        $this->assertSame('TT0011', ExamSchool::nextCode());
    }

    public function test_sample_school_seeder_is_idempotent_and_flags_missing_licences(): void
    {
        $this->seed(LicenseClassSeeder::class);
        $this->seed(ExamSchoolSeeder::class);
        $this->seed(ExamSchoolSeeder::class);

        $this->assertSame(3, ExamSchool::count());
        $vietDuc = ExamSchool::where('tax_code', '0801242963')->sole();
        $this->assertSame('Hải Phòng', $vietDuc->province);
        $this->assertSame(['A1', 'B1', 'B', 'C'], $vietDuc->licenseClasses->pluck('code')->sortBy(fn ($code) => array_search($code, ['A1', 'B1', 'B', 'C']))->values()->all());
        $this->assertContains('Chưa có số giấy phép đào tạo', $vietDuc->eligibilityIssues());
        $this->assertNotNull(ExamSchool::where('province', 'Hưng Yên')->first()?->ward_name);
    }

    public function test_sample_lead_seeder_creates_one_assigned_lead(): void
    {
        $admin = $this->admin();
        $this->seed(LeadSeeder::class);
        $this->seed(LeadSeeder::class);

        $lead = Lead::sole();
        $this->assertSame($admin->id, $lead->assigned_admin_id);
        $this->assertSame('Xã Minh Châu', $lead->ward_name);
        $this->assertSame(['assignment'], $lead->activities->pluck('type')->all());
        $this->actingAs($admin, 'admin')->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Nguyễn Văn Thử');
    }
}
