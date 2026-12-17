<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\AdminUser;
use App\Models\Lead;
use App\Models\Student;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadPipelineTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = AdminUser::create(['name' => 'Tư vấn A', 'email' => 'a@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
    }

    public function test_lead_routes_require_admin_login(): void
    {
        $lead = Lead::factory()->create();

        $this->get(route('admin.leads.show', $lead))->assertRedirect();
        $this->put(route('admin.leads.update', $lead), ['status' => 'won'])->assertRedirect(route('admin.login'));
        $this->post(route('admin.leads.convert', $lead))->assertRedirect(route('admin.login'));
        $this->get(route('admin.students.index'))->assertRedirect();
        $this->assertSame(LeadStatus::New, $lead->fresh()->status);
    }

    public function test_phone_is_normalized_and_duplicates_are_flagged(): void
    {
        $first = Lead::factory()->create(['phone' => '+84 912.345.678']);
        $second = Lead::factory()->create(['phone' => '0912 345 678']);

        $this->assertSame('0912345678', $first->phone_normalized);
        $this->assertSame('0912345678', $second->phone_normalized);
        $this->actingAs($this->admin, 'admin')->get(route('admin.leads.index'))->assertOk()->assertSee('Trùng SĐT');
        $this->get(route('admin.leads.show', $second))->assertOk()->assertSee('#'.$first->id.' '.$first->name);
    }

    public function test_index_filters_by_status_and_phone_search(): void
    {
        Lead::factory()->create(['name' => 'Khách Mới', 'phone' => '0900000001']);
        Lead::factory()->status(LeadStatus::Won)->create(['name' => 'Khách Chốt', 'phone' => '0900000002']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.leads.index', ['status' => 'won']))
            ->assertOk()->assertSee('Khách Chốt')->assertDontSee('Khách Mới');
        $this->get(route('admin.leads.index', ['q' => '+84 900 000 001']))
            ->assertOk()->assertSee('Khách Mới')->assertDontSee('Khách Chốt');
    }

    public function test_update_records_status_assignment_and_appointment_history(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin, 'admin')->put(route('admin.leads.update', $lead), [
            'status' => 'appointment',
            'assigned_admin_id' => $this->admin->id,
            'appointment_at' => '2026-12-12T09:30',
            'email' => ' Khach@Example.TEST ',
        ])->assertRedirect(route('admin.leads.show', $lead))->assertSessionHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadStatus::Appointment, $lead->status);
        $this->assertSame('khach@example.test', $lead->email);
        $this->assertSame('2026-12-12 09:30', $lead->appointment_at->format('Y-m-d H:i'));
        $this->assertEqualsCanonicalizing(['status', 'assignment', 'appointment', 'contact'], $lead->activities()->pluck('type')->all());
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'status', 'body' => 'Mới → Hẹn gặp', 'admin_user_id' => $this->admin->id]);
    }

    public function test_appointment_and_lost_require_their_details(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin, 'admin')->put(route('admin.leads.update', $lead), ['status' => 'appointment'])
            ->assertSessionHasErrors('appointment_at');
        $this->put(route('admin.leads.update', $lead), ['status' => 'lost'])->assertSessionHasErrors('lost_reason');
        $this->assertSame(LeadStatus::New, $lead->fresh()->status);

        $this->put(route('admin.leads.update', $lead), ['status' => 'lost', 'lost_reason' => 'Chọn trung tâm khác'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'body' => 'Mới → Thất bại. Lý do: Chọn trung tâm khác']);
    }

    public function test_admin_adds_progress_note_and_modal_stays_open(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin, 'admin')->post(route('admin.leads.notes.store', $lead), ['body' => 'Đã gọi, hẹn gọi lại thứ 7', 'modal' => 1])
            ->assertRedirect(route('admin.leads.show', ['lead' => $lead, 'modal' => 1, 'saved' => 1]));
        $this->get(route('admin.leads.show', $lead))->assertSee('Đã gọi, hẹn gọi lại thứ 7')->assertSee('Tư vấn A');
        $this->post(route('admin.leads.notes.store', $lead), ['body' => ''])->assertSessionHasErrors('body');
    }

    public function test_won_lead_converts_once_into_student_and_locks_status(): void
    {
        $lead = Lead::factory()->status(LeadStatus::Won)->create([
            'phone' => '0911222333', 'course' => 'hang-b', 'email' => 'hv@example.test',
            'province_code' => '11', 'province' => 'Hà Nội', 'ward_id' => '267', 'ward_name' => 'Xã Minh Châu', 'address_detail' => 'Thôn 2',
        ]);

        $this->actingAs($this->admin, 'admin')->post(route('admin.leads.convert', $lead), ['name' => $lead->name, 'tuition_mode' => 'later'])->assertSessionHasNoErrors();

        $student = Student::sole();
        $this->assertSame($lead->id, $student->lead_id);
        $this->assertSame('0911222333', $student->phone_normalized);
        $this->assertSame('hang-b', $student->license_interest);
        $this->assertSame($this->admin->id, $student->created_by_admin_id);
        $this->assertSame('Thôn 2, Xã Minh Châu, Hà Nội', $student->fullAddress());
        $this->assertSame('267', $student->ward_id);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'converted']);

        $this->post(route('admin.leads.convert', $lead))->assertSessionHasErrors('convert');
        $this->put(route('admin.leads.update', $lead), ['status' => 'lost', 'lost_reason' => 'x'])->assertSessionHasErrors('status');
        $this->assertSame(1, Student::count());
        $this->assertSame(LeadStatus::Won, $lead->fresh()->status);
        $this->get(route('admin.students.index'))->assertOk()->assertSee($lead->name)->assertSee('Lead #'.$lead->id);
    }

    public function test_conversion_requires_won_status_and_no_existing_student(): void
    {
        $open = Lead::factory()->create();
        $this->actingAs($this->admin, 'admin')->post(route('admin.leads.convert', $open))->assertSessionHasErrors('convert');

        Student::factory()->create(['phone' => '0988 777 666']);
        $won = Lead::factory()->status(LeadStatus::Won)->create(['phone' => '+84988777666']);
        $this->post(route('admin.leads.convert', $won))->assertSessionHasErrors('convert');

        $this->assertSame(1, Student::count());
    }

    public function test_admin_creates_manual_lead_from_modal(): void
    {
        $this->post(route('admin.leads.store'), ['name' => 'Khách Gọi', 'phone' => '0911111111'])->assertRedirect(route('admin.login'));
        $this->assertSame(0, Lead::count());

        $response = $this->actingAs($this->admin, 'admin')->post(route('admin.leads.store'), [
            'name' => 'Khách Gọi', 'phone' => '+84 911 111 111', 'note' => 'Gọi hotline', 'assigned_admin_id' => $this->admin->id, 'modal' => 1,
        ]);

        $lead = Lead::sole();
        $response->assertRedirect(route('admin.leads.show', ['lead' => $lead, 'modal' => 1, 'saved' => 1]));
        $this->assertSame(Lead::SOURCE_MANUAL, $lead->source);
        $this->assertSame('0911111111', $lead->phone_normalized);
        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertSame($this->admin->id, $lead->assigned_admin_id);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'created', 'admin_user_id' => $this->admin->id]);
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Tự tạo');
    }

    public function test_manual_lead_requires_valid_name_and_phone(): void
    {
        $this->actingAs($this->admin, 'admin')->from(route('admin.leads.create'))
            ->post(route('admin.leads.store'), ['name' => '', 'phone' => 'abc'])
            ->assertRedirect(route('admin.leads.create'))->assertSessionHasErrors(['name', 'phone']);
        $this->assertSame(0, Lead::count());
    }

    public function test_index_labels_and_filters_lead_source(): void
    {
        Lead::factory()->create(['name' => 'Khách Web', 'source' => 'contact']);
        Lead::factory()->create(['name' => 'Khách Tự Tạo', 'source' => Lead::SOURCE_MANUAL]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.leads.index'))->assertOk()
            ->assertSee('Yêu cầu web · '.now()->format('d/m/Y'))->assertSee('Tự tạo · '.now()->format('d/m/Y'));
        $this->get(route('admin.leads.index', ['source' => 'manual']))->assertOk()->assertSee('Khách Tự Tạo')->assertDontSee('Khách Web');
        $this->get(route('admin.leads.index', ['source' => 'web']))->assertOk()->assertSee('Khách Web')->assertDontSee('Khách Tự Tạo');
    }

    public function test_manual_lead_stores_province_ward_and_detail_from_address_data(): void
    {
        $this->actingAs($this->admin, 'admin')->post(route('admin.leads.store'), [
            'name' => 'Khách Địa Chỉ', 'phone' => '0922222222',
            'province_code' => '11', 'ward_id' => '267', 'address_detail' => ' Số 5 ngõ 12 ',
            // Names sent by the client are ignored; they come from assets/data.
            'province' => 'Sai', 'ward_name' => 'Sai',
        ])->assertSessionHasNoErrors();

        $lead = Lead::sole();
        $this->assertSame(['11', 'Hà Nội', '267', 'Xã Minh Châu', 'Số 5 ngõ 12'], [$lead->province_code, $lead->province, $lead->ward_id, $lead->ward_name, $lead->address_detail]);
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Số 5 ngõ 12, Xã Minh Châu, Hà Nội');
    }

    public function test_ward_must_belong_to_selected_province(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin, 'admin')->post(route('admin.leads.store'), [
            'name' => 'Khách', 'phone' => '0922222223', 'province_code' => '11', 'ward_id' => '268',
        ])->assertSessionHasErrors('ward_id');
        $this->put(route('admin.leads.update', $lead), ['status' => 'new', 'ward_id' => '267'])->assertSessionHasErrors('ward_id');
        $this->post(route('admin.leads.store'), ['name' => 'Khách', 'phone' => '0922222224', 'province_code' => '999'])->assertSessionHasErrors('province_code');
        $this->assertSame(1, Lead::count());
    }

    public function test_update_logs_address_change(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin, 'admin')->put(route('admin.leads.update', $lead), [
            'status' => 'new', 'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Thôn 2',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Thôn 2, Xã Minh Châu, Hà Nội', $lead->fresh()->fullAddress());
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'contact', 'body' => 'Email: '.($lead->email ?? '—').' · Địa chỉ: Thôn 2, Xã Minh Châu, Hà Nội']);
    }

    public function test_wards_endpoint_lists_wards_of_one_province(): void
    {
        $this->getJson(route('admin.address.wards', ['province' => '11']))->assertUnauthorized();

        $wards = $this->actingAs($this->admin, 'admin')->getJson(route('admin.address.wards', ['province' => '11']))->assertOk()->json();

        $this->assertContains(['267', 'Xã Minh Châu'], $wards);
        $this->assertNotContains('268', array_column($wards, 0));
        $this->getJson(route('admin.address.wards', ['province' => 'x']))->assertOk()->assertExactJson([]);
    }

    public function test_lead_pages_show_package_name_instead_of_code(): void
    {
        $this->seed(CourseSeeder::class);
        $lead = Lead::factory()->create(['course' => 'hang-b', 'package' => 'dong-hanh']);
        $unknown = Lead::factory()->create(['course' => 'hang-b', 'package' => 'goi-da-xoa']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.leads.index'))->assertOk()
            ->assertSee('Đồng hành')->assertDontSee('dong-hanh')->assertSee('goi-da-xoa');
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Khóa học Hạng B · Đồng hành');
        $this->get(route('admin.leads.show', $unknown))->assertOk()->assertSee('goi-da-xoa');
    }
}
