<?php

namespace App\Services\App;

use App\Enums\SchoolStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\AppAccount;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Mỗi trường đang hoạt động có một tài khoản giáo viên điều hành, đăng nhập bằng số điện thoại trường, mật khẩu ngẫu nhiên chỉ hiện cho admin một lần. */
class SchoolManagerAccounts
{
    /** Khóa flash giữ tài khoản vừa tạo, đã mã hóa, cho partial admin.partials.manager-credentials. */
    public const FLASH = 'manager_accounts';

    /** Không có ký tự dễ đọc nhầm như 0/o, 1/l/i. */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** @var list<array{school: string, phone: string, password: string}> */
    private array $created = [];

    /** Trường chờ duyệt chưa có tài khoản: form đăng ký đối tác là công khai. */
    public function needsManager(ExamSchool $school): bool
    {
        return $school->status === SchoolStatus::Active && ! $school->managers()->exists();
    }

    /**
     * Tạo tài khoản điều hành nếu trường chưa có. Gọi lại nhiều lần không tạo trùng.
     *
     * @return string|null câu báo cho admin, null khi không có gì cần làm
     */
    public function ensure(ExamSchool $school): ?string
    {
        if (! $this->needsManager($school)) {
            return null;
        }
        $phone = Lead::normalizePhone($school->phone);
        if (! preg_match('/^\d{8,15}$/', $phone)) {
            return 'Chưa tạo được tài khoản điều hành vì trường chưa có số điện thoại hợp lệ. Bổ sung số rồi lưu lại.';
        }

        return DB::transaction(function () use ($school, $phone): ?string {
            ExamSchool::query()->whereKey($school->id)->lockForUpdate()->first();
            if (! $this->needsManager($school)) {
                return null;
            }
            if (AppAccount::query()->where('role', AppAccount::TEACHER)->where('phone', $phone)->exists()) {
                return "Chưa tạo được tài khoản điều hành vì số {$phone} đã là tài khoản giáo viên khác. Đổi số của trường rồi lưu lại.";
            }
            $manager = Teacher::create([
                'exam_school_id' => $school->id,
                'position' => TeacherPosition::Manager,
                'name' => Str::limit('Điều hành '.$school->name, 97),
                'phone' => $phone,
                'license_classes' => $school->licenseClasses()->pluck('code')->all(),
                'status' => TeacherStatus::Approved,
                'approved_at' => now(),
                'approved_by_admin_id' => auth('admin')->id(),
            ]);
            $password = implode('-', array_map(fn (): string => $this->randomPart(), range(1, 3)));
            AppAccount::create([
                'role' => AppAccount::TEACHER,
                'teacher_id' => $manager->id,
                'phone' => $phone,
                // Mật khẩu ngẫu nhiên đủ dài nên băm 8 vòng vẫn an toàn, và nhập Excel nhiều trường không bị chậm.
                'password' => Hash::make($password, ['rounds' => min(8, (int) config('hashing.bcrypt.rounds', 12))]),
            ]);

            $this->created[] = ['school' => $school->name, 'phone' => $phone, 'password' => $password];

            return 'Đã tạo tài khoản điều hành.';
        });
    }

    /** Chuyển mật khẩu vừa tạo sang trang kế tiếp, đúng một lần. */
    public function flashCreated(): void
    {
        if ($this->created !== []) {
            session()->flash(self::FLASH, encrypt($this->created));
            $this->created = [];
        }
    }

    private function randomPart(): string
    {
        return implode('', array_map(fn (): string => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)], range(1, 4)));
    }
}
