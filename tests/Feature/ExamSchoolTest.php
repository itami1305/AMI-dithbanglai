<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ExamSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExamSchoolTest extends TestCase
{
    use RefreshDatabase;

    private function spreadsheet(array $rows): UploadedFile
    {
        $sheet = new Spreadsheet;
        $sheet->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), 'schools');
        (new Xlsx($sheet))->save($path);
        $sheet->disconnectWorksheets();

        return new UploadedFile($path, 'schools.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_import_upserts_by_code_and_public_pages_show_schools(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        ExamSchool::create(['code' => 'A1', 'name' => 'Old', 'province' => 'Hà Nội', 'address' => 'Old address']);
        $file = $this->spreadsheet([
            ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại'],
            ['A1', 'Trường A', 'Hà Nội', 'Địa chỉ A', '0901234567'],
            ['B2', 'Trường B', 'Đà Nẵng', 'Địa chỉ B', ''],
        ]);
        $this->actingAs($admin, 'admin')->post(route('admin.content.schools.import'), ['file' => $file])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_schools', 2);
        $this->assertDatabaseHas('exam_schools', ['code' => 'A1', 'name' => 'Trường A']);
        $this->get('/?tinh=Hà Nội')->assertOk()->assertSee('Trường A')->assertDontSee('Trường B');
        $this->get('/lich-thi?tinh=Đà Nẵng')->assertOk()->assertSee('Trường B')->assertDontSee('Trường A');
        unlink($file->getRealPath());
    }

    public function test_import_button_opens_separate_form_and_validation_stays_in_modal(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.content.index', 'schools'))
            ->assertOk()
            ->assertSee('data-modal-url>Nhập Excel</a>', false)
            ->assertDontSee('name="file"', false);

        $this->get(route('admin.content.schools.import.form', ['modal' => 1]))
            ->assertOk()
            ->assertSee('name="file"', false)
            ->assertSee('modal-page', false);

        $this->from(route('admin.content.schools.import.form', ['modal' => 1]))
            ->post(route('admin.content.schools.import', ['modal' => 1]), [])
            ->assertRedirect(route('admin.content.schools.import.form', ['modal' => 1]))
            ->assertSessionHasErrors('file');

    }

    public function test_invalid_row_does_not_partially_import(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $file = $this->spreadsheet([
            ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại'],
            ['A1', 'Trường A', 'Hà Nội', 'Địa chỉ A', ''],
            ['B2', '', 'Hà Nội', 'Địa chỉ B', ''],
        ]);
        $this->actingAs($admin, 'admin')->post(route('admin.content.schools.import'), ['file' => $file])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('exam_schools', 0);
        unlink($file->getRealPath());
    }
}
