<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Models\AdminUser;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerApplicationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'school_name' => 'Trung tâm Lái xe Minh Châu',
            'type' => 'both',
            'contact_name' => 'Trần Văn B',
            'phone' => '0912 345 678',
            'email' => 'lienhe@example.test',
            'province_code' => '11',
            'ward_id' => '267',
            'address_detail' => 'Thôn 2',
        ];
    }

    public function test_school_page_shows_partner_form_with_province_picker(): void
    {
        $this->get('/truong-thi')->assertOk()
            ->assertSee('data-open-modal="partner-modal"', false)
            ->assertSee('Đăng Ký Trường Đối Tác')
            ->assertSee('data-ward-url="'.route('address.wards').'"', false)
            ->assertSee('<option value="11"', false);
        $wards = $this->getJson(route('address.wards', ['province' => '11']))->assertOk()->json();
        $this->assertContains(['267', 'Xã Minh Châu'], $wards);
    }

    public function test_partner_registration_creates_pending_school_hidden_from_website(): void
    {
        $this->from('/truong-thi')->post(route('partner.store'), $this->payload(['province' => 'Giả mạo', 'contact_title' => 'Giám đốc', 'note' => 'Có sân B']))
            ->assertRedirect('/truong-thi')->assertSessionHas('partner_sent');

        $school = ExamSchool::sole();
        $this->assertSame(SchoolStatus::Pending, $school->status);
        $this->assertSame(['Trung tâm Lái xe Minh Châu', 'Trần Văn B', 'Hà Nội', 'Xã Minh Châu'], [$school->name, $school->representative, $school->province, $school->ward_name]);
        $this->assertStringContainsString('Người liên hệ: Trần Văn B (Giám đốc).', $school->notes);
        $this->assertStringContainsString('Lời nhắn: Có sân B', $school->notes);
        $this->assertDatabaseCount('leads', 0);

        ExamSchedule::create(['exam_school_id' => $school->id, 'date' => today()->addMonth()->format('Y-m-d'), 'license_classes' => ['B']]);
        $this->get('/truong-thi')->assertOk()->assertSee('0 trường trên toàn quốc')->assertDontSee('data-school-id="'.$school->id.'"', false);
        $this->get('/?tinh=Hà Nội')->assertOk()->assertDontSee($school->name);
        $this->get('/lich-thi')->assertOk()->assertSee('0 lịch thi phù hợp');
    }

    public function test_partner_application_rejects_ward_outside_province_and_bots(): void
    {
        $this->from('/truong-thi')->post(route('partner.store'), $this->payload(['province_code' => '13']))
            ->assertRedirect('/truong-thi')->assertSessionHasErrorsIn('partner', 'ward_id');
        $this->from('/truong-thi')->post(route('partner.store'), $this->payload(['ward_id' => '']))
            ->assertSessionHasErrorsIn('partner', 'ward_id');
        $this->from('/truong-thi')->post(route('partner.store'), $this->payload(['website' => 'spam']));

        $this->assertDatabaseCount('exam_schools', 0);
    }

    public function test_admin_filters_pending_schools_and_approves_them(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'partner@example.test', 'password' => 'password-long', 'is_active' => true]);
        $pending = ExamSchool::factory()->create(['name' => 'Trường Chờ Duyệt', 'status' => SchoolStatus::Pending]);
        ExamSchool::factory()->create(['name' => 'Trường Đang Hoạt Động']);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.schools.index', ['status' => 'pending']))->assertOk()
            ->assertSee('Chờ duyệt <b>1</b>', false)
            ->assertSee('Trường Chờ Duyệt')->assertDontSee('Trường Đang Hoạt Động')
            ->assertSee(route('admin.schools.approve', $pending), false);

        $this->post(route('admin.schools.approve', $pending), ['return_status' => 'pending'])
            ->assertRedirect(route('admin.schools.index', ['status' => 'pending']));
        $this->assertSame(SchoolStatus::Active, $pending->refresh()->status);
        $this->post(route('admin.schools.approve', $pending))->assertStatus(422);

        $this->get('/truong-thi')->assertSee('data-school-id="'.$pending->id.'"', false);
    }
}
