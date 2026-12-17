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
        ExamSchool::create(['code' => 'A1', 'name' => 'Old', 'province' => 'Hà Nội', 'address_detail' => 'Old address']);
        $file = $this->spreadsheet([
            ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại'],
            ['A1', 'Trường A', 'Hà Nội', 'Địa chỉ A', '0901234567'],
            ['B2', 'Trường B', 'Đà Nẵng', 'Địa chỉ B', ''],
        ]);
        $this->actingAs($admin, 'admin')->post(route('admin.content.schools.import'), ['file' => $file])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_schools', 2);
        $this->assertDatabaseHas('exam_schools', ['code' => 'A1', 'name' => 'Trường A']);
        $this->assertDatabaseHas('app_accounts', ['role' => 'teacher', 'phone' => '0901234567']);
        $this->assertStringContainsString('1 trường chưa tạo được tài khoản', session('status'));
        $this->get('/?tinh=Hà Nội')->assertOk()->assertSee('Trường A')->assertDontSee('Trường B');
        $this->get('/truong-thi?tinh=Đà Nẵng')->assertOk()->assertSee('1 trường tại Đà Nẵng')->assertSee('Trường B');
        unlink($file->getRealPath());
    }

    public function test_import_button_opens_separate_form_and_validation_stays_in_modal(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.schools.index'))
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

    public function test_import_maps_old_province_names_and_optional_ward_column(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $file = $this->spreadsheet([
            ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại', 'Xã/phường'],
            ['HN1', 'Trường Minh Châu', 'TP. Hà Nội', 'Thôn 2', '', 'Minh Châu'],
            ['BD1', 'Trường Bình Dương', 'Bình Dương', 'Đường DT743', '', ''],
        ]);

        $this->actingAs($admin, 'admin')->post(route('admin.content.schools.import'), ['file' => $file])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('exam_schools', ['code' => 'HN1', 'province_code' => '11', 'province' => 'Hà Nội', 'ward_id' => '267', 'ward_name' => 'Xã Minh Châu', 'address_detail' => 'Thôn 2']);
        $this->assertDatabaseHas('exam_schools', ['code' => 'BD1', 'province_code' => '12', 'province' => 'Hồ Chí Minh', 'ward_id' => null]);
        $this->get('/truong-thi?tinh=Bình Dương')->assertOk()->assertSee('1 trường tại Hồ Chí Minh')->assertSee('Trường Bình Dương');
        unlink($file->getRealPath());
    }

    public function test_import_rejects_unknown_province_or_ward_with_line_numbers(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $file = $this->spreadsheet([
            ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại', 'Xã/phường'],
            ['A1', 'Trường A', 'Hà Nội', 'Địa chỉ A', '', ''],
            ['B2', 'Trường B', 'Tỉnh Không Có', 'Địa chỉ B', '', ''],
            ['C3', 'Trường C', 'Đà Nẵng', 'Địa chỉ C', '', 'Minh Châu'],
        ]);

        $this->actingAs($admin, 'admin')->post(route('admin.content.schools.import'), ['file' => $file])
            ->assertSessionHasErrors(['file' => 'Không nhập file vì có lỗi — dòng 3: không nhận ra tỉnh/thành "Tỉnh Không Có"; dòng 4: xã/phường "Minh Châu" không thuộc Đà Nẵng.']);
        $this->assertDatabaseCount('exam_schools', 0);
        unlink($file->getRealPath());
    }

    public function test_admin_form_saves_school_address_from_data_set(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school@example.test', 'password' => 'password-long', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.schools.create'))->assertOk()
            ->assertSee('name="province_code"', false)->assertSee('name="ward_id"', false)->assertDontSee('name="province"', false);

        $this->post(route('admin.schools.store'), ['code' => 'X1', 'name' => 'Trường X', 'type' => 'training', 'status' => 'active', 'address_detail' => 'Số 1'])
            ->assertSessionHasErrors('province_code');
        $this->post(route('admin.schools.store'), ['code' => 'X1', 'name' => 'Trường X', 'type' => 'training', 'status' => 'active', 'province_code' => '13', 'ward_id' => '267', 'address_detail' => 'Số 1'])
            ->assertSessionHasErrors('ward_id');
        $this->post(route('admin.schools.store'), ['code' => 'X1', 'name' => 'Trường X', 'type' => 'training', 'status' => 'active', 'province_code' => '11', 'ward_id' => '267', 'address_detail' => 'Số 1', 'province' => 'Sai'])
            ->assertSessionHasNoErrors();

        $school = ExamSchool::sole();
        $this->assertSame('Số 1, Xã Minh Châu, Hà Nội', $school->fullAddress());
        $this->get('/?tinh=Hà Nội')->assertOk()->assertSee('Số 1, Xã Minh Châu · Hà Nội');
    }
}
