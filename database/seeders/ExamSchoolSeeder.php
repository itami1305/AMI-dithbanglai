<?php

namespace Database\Seeders;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\AppAccount;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Models\Teacher;
use App\Support\VietnamAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sample schools gathered from public sources (press, tax registry, the school's own pages) in 12/2026.
 * Licence numbers and facility figures were not published, so they stay empty and the schools show as
 * "chưa đủ điều kiện" until someone checks the original documents. Existing schools (same name) are kept.
 * Not part of DatabaseSeeder: run it explicitly with `php artisan db:seed --class=ExamSchoolSeeder`.
 */
class ExamSchoolSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ($this->schools() as $school) {
                $classes = $school['classes'];
                $manager = $school['manager'] ?? null;
                unset($school['classes'], $school['manager']);
                $school['province'] = VietnamAddress::provinceName($school['province_code']);
                $school['ward_name'] = VietnamAddress::wardName($school['ward_id']);

                $examSchool = ExamSchool::query()->firstWhere('name', $school['name']);
                if ($examSchool === null) {
                    $examSchool = ExamSchool::create($school);
                    $examSchool->licenseClasses()->sync(LicenseClass::query()->whereIn('code', $classes)->pluck('id'));
                }

                // Tạo manager nếu chưa có (kể cả trường đã tồn tại từ trước).
                $hasManager = Teacher::query()
                    ->where('exam_school_id', $examSchool->id)
                    ->where('position', TeacherPosition::Manager->value)
                    ->exists();

                if ($manager !== null && ! $hasManager) {
                    $password = Str::random(12);
                    $teacher = Teacher::create([
                        'exam_school_id' => $examSchool->id,
                        'position' => TeacherPosition::Manager,
                        'name' => $manager['name'],
                        'phone' => $manager['phone'],
                        'email' => $manager['email'] ?? null,
                        'license_classes' => [],
                        'status' => TeacherStatus::Approved,
                        'approved_at' => now(),
                    ]);
                    AppAccount::create([
                        'role' => AppAccount::TEACHER,
                        'phone' => $teacher->phone,
                        'password' => $password,
                        'teacher_id' => $teacher->id,
                        'is_active' => true,
                    ]);
                    $this->command->info("Trường: {$examSchool->name}");
                    $this->command->info("  Giáo viên điều hành: {$teacher->name} | SĐT: {$teacher->phone} | Mật khẩu app: {$password}");
                }
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function schools(): array
    {
        return [
            [
                'name' => 'Trường Trung cấp nghề Châu Hưng',
                'type' => SchoolType::Both,
                'status' => SchoolStatus::Active,
                'province_code' => '27',
                'ward_id' => '8731',
                'address_detail' => 'Thôn Ngọc Lịch',
                'phone' => '02213997151',
                'legal_name' => 'Trường Trung cấp nghề Châu Hưng',
                'classes' => ['A1', 'B1'],
                'manager' => ['name' => 'Tống Thanh Tùng', 'phone' => '02213997151'],
                'notes' => "Nguồn: Báo Đại biểu Nhân dân, 02/12/2026.\n"
                    .'Ông Tống Thanh Tùng là Phó Hiệu trưởng, Giám đốc Trung tâm Đào tạo lái xe. '
                    .'Trường đào tạo mô tô ba bánh hạng B1 (223 học viên tính đến 06/11/2026) và hạng A1, A; '
                    .'CSGT Công an tỉnh Hưng Yên tổ chức sát hạch tại sân của trường. '
                    .'Chưa có số giấy phép, loại trung tâm sát hạch và số liệu cơ sở vật chất: cần đối chiếu giấy tờ gốc.',
            ],
            [
                'name' => 'Trung tâm Giáo dục nghề nghiệp và Sát hạch lái xe Việt Đức',
                'type' => SchoolType::Both,
                'status' => SchoolStatus::Active,
                'province_code' => '14',
                'ward_id' => '20494',
                'address_detail' => 'Số 115, khu Nguyễn Văn Trỗi',
                'legal_name' => 'Trung tâm Giáo dục nghề nghiệp và Sát hạch lái xe Việt Đức',
                'tax_code' => '0801242963',
                'representative' => 'Trần Thế Đức',
                'exam_center_grade' => 2,
                'classes' => ['A1', 'B1', 'B', 'C'],
                'manager' => ['name' => 'Trần Thế Đức', 'phone' => '0801242963'],
                'notes' => "Nguồn: tra cứu mã số thuế (thuvienphapluat.vn), trang Facebook của trung tâm, Báo Xây dựng 04/2025.\n"
                    .'Địa chỉ cũ: Thị trấn Nam Sách, huyện Nam Sách, tỉnh Hải Dương. '
                    .'Trung tâm tự giới thiệu đào tạo và sát hạch các hạng A1, B1, B2, C (B2 cũ tương ứng hạng B mới); '
                    .'danh bạ doanh nghiệp ghi là trung tâm sát hạch loại 2. Đã là điểm thi khi CSGT Hải Dương lần đầu tổ chức sát hạch (25-26/04/2025). '
                    .'Các trang ghi số điện thoại khác nhau (0927 783 666, 0904 387 678, 0828 636 666) nên chưa nhập. '
                    .'Chưa có số giấy phép đào tạo, số giấy chứng nhận sát hạch: cần đối chiếu giấy tờ gốc.',
            ],
            // Trường dùng để thử, dữ liệu kèm theo nằm ở SchoolDemoSeeder. Bản chụp giấy phép không đưa vào seed.
            [
                'name' => SchoolDemoSeeder::SCHOOL,
                'type' => SchoolType::Both,
                'status' => SchoolStatus::Active,
                'province_code' => '11',
                'ward_id' => '14859',
                'address_detail' => '235 Cầu Giấy',
                'phone' => '0908545415',
                'representative' => 'ChươngNV AMI',
                'email' => 'it.ami1305@gmail.com',
                'training_license_no' => '19001000',
                'exam_center_cert_no' => '055555656465',
                'exam_center_grade' => 1,
                'exam_center_cert_issued_at' => '2026-05-23',
                'exam_center_cert_expires_at' => '2030-05-23',
                'classes' => ['A1', 'B1', 'B', 'C1', 'C', 'D', 'BE'],
                'manager' => ['name' => 'gv quản lý test', 'phone' => '0123456789'],
                'notes' => 'Trường để test, không phải đối tác thật.',
            ],
        ];
    }
}
