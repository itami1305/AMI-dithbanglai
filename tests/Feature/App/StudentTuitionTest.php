<?php

namespace Tests\Feature\App;

use App\Enums\LeadStatus;
use App\Models\AdminUser;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\Lead;
use App\Models\Student;

class StudentTuitionTest extends AppTestCase
{
    private CoursePackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]), 'admin');
        $this->package = Course::query()->where('slug', 'hang-b')->sole()->packages()->where('code', 'dong-hanh')->sole();
        $this->package->update(['amount' => 19_000_000]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(array $changes = []): array
    {
        return $changes + [
            'tuition_mode' => 'now', 'tuition_package' => (string) $this->package->id, 'tuition_amount' => 19_000_000,
            'installments' => [['amount' => 19_000_000, 'due_date' => today()->addWeek()->toDateString()]],
        ];
    }

    private function wonLead(): Lead
    {
        return Lead::factory()->status(LeadStatus::Won)->create(['phone' => '0911222333', 'course' => 'hang-b', 'package' => 'dong-hanh']);
    }

    public function test_conversion_creates_tuition_from_the_lead_package(): void
    {
        $lead = $this->wonLead();
        $this->get(route('admin.leads.convert.form', $lead))->assertOk()->assertSee('value="'.$this->package->id.'" data-amount="19000000" selected', false);

        $this->post(route('admin.leads.convert', $lead), $this->form([
            'name' => 'Học viên mới', 'tuition_discount' => 1_000_000, 'tuition_discount_reason' => 'Nhóm 3 người',
            // Nhập ngược hạn: hệ thống tự xếp lại.
            'installments' => [4 => ['amount' => 10_000_000, 'due_date' => today()->addMonth()->toDateString()], 7 => ['amount' => 8_000_000, 'due_date' => today()->toDateString()]],
            'deposit_amount' => 2_000_000, 'deposit_paid_at' => today()->toDateString(), 'deposit_method' => 'transfer',
        ]))->assertSessionHasNoErrors();

        $student = Student::query()->where('lead_id', $lead->id)->sole();
        $this->assertSame([[$this->package->id, 19_000_000], [null, -1_000_000]], $student->charges->map(fn ($row) => [$row->course_package_id, $row->amount])->all());
        $this->assertSame('Giảm giá: Nhóm 3 người', $student->charges->last()->name);
        $this->assertSame([['Đợt 1', 8_000_000], ['Đợt 2', 10_000_000]], $student->installments->map(fn ($row) => [$row->name, $row->amount])->all());
        $this->assertSame(16_000_000, $student->debt());

        // Đổi giá gói sau khi chốt không ảnh hưởng hồ sơ cũ.
        $this->package->update(['amount' => 25_000_000]);
        $this->assertSame(16_000_000, $student->fresh()->debt());
        $this->get(route('admin.leads.convert.form', $lead))->assertRedirect(route('admin.leads.show', $lead));
    }

    public function test_conversion_requires_an_explicit_tuition_choice(): void
    {
        $lead = $this->wonLead();
        $this->post(route('admin.leads.convert', $lead), ['name' => 'Học viên'])->assertSessionHasErrors('tuition_mode');
        $this->post(route('admin.leads.convert', $lead), $this->form(['name' => 'Học viên', 'tuition_amount' => 1]))->assertSessionHasErrors('tuition_amount');
        $this->assertFalse($lead->isConverted());

        $this->post(route('admin.leads.convert', $lead), ['name' => 'Học viên', 'tuition_mode' => 'later'])->assertSessionHasNoErrors();
        $this->assertFalse($lead->student->hasTuition());
        $this->get(route('admin.students.app.show', $lead->student))->assertOk()->assertSee('Chưa lập học phí')->assertDontSee('Không nợ');
        $this->get(route('admin.students.index'))->assertOk()->assertSee('Chưa lập học phí');
    }

    public function test_invalid_tuition_is_rejected(): void
    {
        $url = route('admin.students.app.tuition.store', $this->student);
        $due = today()->toDateString();
        foreach ([
            ['tuition_package', ['tuition_package' => '']],
            ['tuition_package', ['tuition_package' => '999999']],
            ['tuition_name', ['tuition_package' => 'custom']],
            ['tuition_discount_reason', ['tuition_discount' => 1_000_000]],
            ['tuition_discount', ['tuition_discount' => 20_000_000, 'tuition_discount_reason' => 'x']],
            ['installments', ['installments' => [['amount' => 18_000_000, 'due_date' => $due]]]],
            ['installments', ['installments' => []]],
            ['installments.0.due_date', ['installments' => [['amount' => 19_000_000]]]],
            ['deposit_amount', ['deposit_amount' => 19_000_001, 'deposit_paid_at' => $due, 'deposit_method' => 'cash']],
            ['deposit_method', ['deposit_amount' => 1000, 'deposit_paid_at' => $due, 'deposit_method' => 'adjustment']],
            ['deposit_paid_at', ['deposit_amount' => 1000, 'deposit_paid_at' => today()->addDay()->toDateString(), 'deposit_method' => 'cash']],
        ] as [$field, $changes]) {
            $this->post($url, $this->form($changes))->assertSessionHasErrors($field);
        }
        $this->package->update(['is_active' => false]);
        $this->post($url, $this->form())->assertSessionHasErrors('tuition_package');
        $this->assertFalse($this->student->hasTuition());
    }

    public function test_existing_student_gets_tuition_once(): void
    {
        $url = route('admin.students.app.tuition.create', $this->student);
        $this->get(route('admin.finance.debts', ['filter' => 'unset']))->assertOk()->assertSee($this->student->name)->assertSee($url);
        $this->get($url)->assertOk()->assertDontSee('Chưa chốt học phí');

        $custom = $this->form(['tuition_package' => 'custom', 'tuition_name' => 'Trọn gói theo nhóm', 'tuition_amount' => 5_000_000, 'installments' => [['amount' => 5_000_000, 'due_date' => today()->toDateString()]]]);
        $this->post($url, $custom)->assertRedirect(route('admin.students.app.show', $this->student));
        $this->post($url, $custom)->assertSessionHasErrors('tuition');

        $this->assertSame([['Trọn gói theo nhóm', null]], $this->student->charges()->get()->map(fn ($row) => [$row->name, $row->course_package_id])->all());
        $this->assertSame('Đóng một lần', $this->student->installments()->sole()->name);
        $this->get($url)->assertRedirect();
        $this->get(route('admin.finance.debts', ['filter' => 'unset']))->assertOk()->assertDontSee($this->student->name);
        $this->get(route('admin.finance.debts'))->assertOk()->assertSee($this->student->name)->assertSee('5.000.000đ');
    }

    public function test_full_discount_counts_as_set_without_debt(): void
    {
        $this->post(route('admin.students.app.tuition.store', $this->student), $this->form(['tuition_discount' => 19_000_000, 'tuition_discount_reason' => 'Học bổng', 'installments' => []]))->assertSessionHasNoErrors();
        $this->assertTrue($this->student->hasTuition());
        $this->assertSame(0, $this->student->debt());
        $this->assertSame(0, $this->student->installments()->count());
    }
}
