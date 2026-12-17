<?php

namespace App\Services\App;

use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\Lead;
use App\Models\Student;
use App\Models\StudentPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Lập học phí cho học viên: gói hoặc giá thỏa thuận, giảm giá, lịch đóng, tiền cọc. Dùng khi tạo hồ sơ và cho hồ sơ chưa có học phí. */
class StudentTuition
{
    public const NOW = 'now';

    public const LATER = 'later';

    /** Giá trị ô "Gói học" khi không bán theo gói niêm yết. */
    public const CUSTOM = 'custom';

    public const MAX_INSTALLMENTS = 12;

    private const MAX_AMOUNT = 1_000_000_000;

    /**
     * Dữ liệu cho form học phí, chọn sẵn gói khách đã đăng ký nếu gói còn bán.
     *
     * @return array{tuitionCourses: Collection<int, Course>, leadPackage: CoursePackage|null}
     */
    public function options(?Lead $lead): array
    {
        $courses = Course::query()->where('is_active', true)->with('packages')->orderBy('sort_order')->get();

        return [
            'tuitionCourses' => $courses,
            'leadPackage' => filled($lead?->package) ? $courses->firstWhere('slug', $lead->course)?->packages->firstWhere('code', $lead->package) : null,
        ];
    }

    /**
     * Kiểm tra form học phí và tính ra các khoản cần lưu.
     *
     * @param  array<string, mixed>  $input
     * @return array{charges: list<array<string, mixed>>, installments: list<array<string, mixed>>, payment: array<string, mixed>|null}|null null khi admin chọn "Chưa chốt học phí"
     */
    public function resolve(array $input): ?array
    {
        $mode = Validator::make($input, ['tuition_mode' => ['required', Rule::in([self::NOW, self::LATER])]], ['tuition_mode.*' => 'Cần lập học phí hoặc chọn "Chưa chốt học phí".'])->validate()['tuition_mode'];
        if ($mode === self::LATER) {
            return null;
        }

        $data = $this->validate($input);
        $package = $data['tuition_package'] === self::CUSTOM ? null : $this->package((int) $data['tuition_package']);
        $amount = (int) $data['tuition_amount'];
        $discount = (int) ($data['tuition_discount'] ?? 0);
        $total = $amount - $discount;
        $deposit = (int) ($data['deposit_amount'] ?? 0);
        $installments = $total > 0 ? $this->installments($data['installments'] ?? []) : [];

        $errors = array_filter([
            'tuition_amount' => $package && $package->amount !== $amount ? "Giá gói {$package->name} hiện là ".$this->money($package->amount).'. Hãy chọn lại gói, hoặc dùng "Giá thỏa thuận".' : null,
            'tuition_discount' => $total < 0 ? 'Tiền giảm không được lớn hơn học phí.' : null,
            'installments' => $total >= 0 && array_sum(array_column($installments, 'amount')) !== $total ? 'Tổng các đợt phải bằng số phải đóng '.$this->money($total).'.' : null,
            'deposit_amount' => $total >= 0 && $deposit > $total ? 'Số đã thu không được lớn hơn số phải đóng '.$this->money($total).'.' : null,
        ]);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $charges = [[
            'course_package_id' => $package?->id,
            'name' => $package ? "{$package->course->name} · {$package->name}" : $data['tuition_name'],
            'amount' => $amount,
        ]];
        if ($discount > 0) {
            $charges[] = ['name' => 'Giảm giá: '.$data['tuition_discount_reason'], 'amount' => -$discount];
        }

        return [
            'charges' => $charges,
            'installments' => $installments,
            'payment' => $deposit > 0 ? ['amount' => $deposit, 'paid_at' => $data['deposit_paid_at'], 'method' => $data['deposit_method'], 'note' => 'Thu khi lập học phí'] : null,
        ];
    }

    /**
     * Lưu các khoản đã tính. Chỉ lập được một lần; phát sinh sau đó thì thêm từng khoản.
     *
     * @param  array{charges: list<array<string, mixed>>, installments: list<array<string, mixed>>, payment: array<string, mixed>|null}  $plan
     */
    public function create(Student $student, array $plan): void
    {
        DB::transaction(function () use ($student, $plan): void {
            Student::query()->whereKey($student->id)->lockForUpdate()->first();
            if (! $this->canCreate($student)) {
                throw ValidationException::withMessages(['tuition' => 'Học viên đã có khoản phải đóng hoặc lịch đóng. Hãy sửa từng khoản ở phần Học phí.']);
            }
            $student->charges()->createMany($plan['charges']);
            $student->installments()->createMany($plan['installments']);
            if ($plan['payment'] !== null) {
                $student->payments()->create($plan['payment']);
            }
        });
    }

    public function canCreate(Student $student): bool
    {
        return ! $student->charges()->exists() && ! $student->installments()->exists();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validate(array $input): array
    {
        $money = ['integer', 'min:1', 'max:'.self::MAX_AMOUNT];
        $hasDeposit = is_numeric($input['deposit_amount'] ?? null) && $input['deposit_amount'] > 0;
        $hasDiscount = is_numeric($input['tuition_discount'] ?? null) && $input['tuition_discount'] > 0;

        return Validator::make($input, [
            'tuition_package' => ['required', 'string'],
            'tuition_name' => ['nullable', 'required_if:tuition_package,'.self::CUSTOM, 'string', 'max:150'],
            'tuition_amount' => ['required', ...$money],
            'tuition_discount' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT],
            'tuition_discount_reason' => ['nullable', Rule::requiredIf($hasDiscount), 'string', 'max:130'],
            'installments' => ['nullable', 'array', 'max:'.self::MAX_INSTALLMENTS],
            'installments.*' => ['array'],
            'installments.*.amount' => ['required', ...$money],
            'installments.*.due_date' => ['required', 'date'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT],
            'deposit_paid_at' => ['nullable', Rule::requiredIf($hasDeposit), 'date', 'before_or_equal:today'],
            'deposit_method' => ['nullable', Rule::requiredIf($hasDeposit), Rule::in(array_keys(Arr::except(StudentPayment::METHODS, 'adjustment')))],
        ], [
            'required' => 'Cần nhập :attribute.',
            'required_if' => 'Cần nhập :attribute.',
            'tuition_package.required' => 'Cần chọn gói học hoặc giá thỏa thuận.',
            'integer' => ':Attribute phải là số nguyên.',
            'min' => ':Attribute không hợp lệ.',
            'max' => ':Attribute vượt mức cho phép.',
            'date' => ':Attribute không hợp lệ.',
            'in' => ':Attribute không hợp lệ.',
            'deposit_paid_at.before_or_equal' => 'Ngày thu không được sau hôm nay.',
        ], [
            'tuition_name' => 'nội dung học phí', 'tuition_amount' => 'học phí', 'tuition_discount' => 'tiền giảm', 'tuition_discount_reason' => 'lý do giảm giá',
            'installments' => 'số đợt đóng', 'installments.*.amount' => 'số tiền từng đợt', 'installments.*.due_date' => 'hạn đóng từng đợt',
            'deposit_amount' => 'số tiền đã thu', 'deposit_paid_at' => 'ngày thu', 'deposit_method' => 'hình thức thu',
        ])->validate();
    }

    private function package(int $id): CoursePackage
    {
        return CoursePackage::query()->with('course')->where('is_active', true)->whereRelation('course', 'is_active', true)->find($id)
            ?? throw ValidationException::withMessages(['tuition_package' => 'Gói học không còn bán. Hãy chọn gói khác.']);
    }

    /**
     * Xếp theo hạn đóng rồi đặt tên đợt.
     *
     * @param  array<array-key, array{amount: mixed, due_date: string}>  $rows
     * @return list<array{name: string, amount: int, due_date: string}>
     */
    private function installments(array $rows): array
    {
        $sorted = collect($rows)->sortBy(fn (array $row): int => (int) strtotime($row['due_date']))->values();

        return $sorted->map(fn (array $row, int $index): array => [
            'name' => $sorted->count() === 1 ? 'Đóng một lần' : 'Đợt '.($index + 1),
            'amount' => (int) $row['amount'],
            'due_date' => $row['due_date'],
        ])->all();
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', '.').'đ';
    }
}
