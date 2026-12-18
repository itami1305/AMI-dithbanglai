<?php

namespace App\Models;

use App\Enums\TrainingCourseStatus;
use App\Enums\TrainingProgram;
use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\TrainingCourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Khóa đào tạo của một trường. Không phải "courses" (khóa giới thiệu trên website). */
class TrainingCourse extends Model
{
    /** @use HasFactory<TrainingCourseFactory> */
    use Auditable, HasFactory;

    /** Mã khóa theo mục II Phụ lục XXVII Thông tư 17/2026/TT-BXD: mã cơ sở (5 số), K, 2 số cuối năm mở khóa, 4 số thứ tự. */
    public const CODE_PATTERN = '/^\d{5}K(\d{2})(?!0000)\d{4}$/';

    /** Ngày không bắt buộc của khóa và tên gọi trong thông báo lỗi. */
    public const OPTIONAL_DATES = [
        'decided_on' => 'ngày quyết định khai giảng', 'theory_test_on' => 'ngày kiểm tra lý thuyết', 'practice_test_on' => 'ngày kiểm tra thực hành',
        'public_starts_on' => 'ngày khai giảng hiện cho học viên', 'roster_closes_on' => 'ngày chốt khóa', 'basic_yard_on' => 'ngày học sân thô',
        'dat_starts_on' => 'ngày chạy DAT', 'figure_yard_on' => 'ngày tập sa hình', 'exam_expected_on' => 'ngày sát hạch dự kiến',
    ];

    /** Số giáo viên, xe ở mục III Kế hoạch đào tạo (Mẫu số 03). */
    public const PLAN_COUNTS = [
        'course_teachers' => 'số giáo viên của khóa', 'teachers_in_use' => 'số giáo viên đang sử dụng',
        'course_vehicles' => 'số xe của khóa', 'vehicles_in_use' => 'số xe đang sử dụng',
    ];

    protected $fillable = [
        'exam_school_id', 'license_class_code', 'program', 'code', 'name', 'status', 'starts_on', 'ends_on', 'class_theory_students', 'remote_theory_students',
        'report_no', 'reported_on', 'decision_no', 'decided_on', 'theory_test_on', 'practice_test_on', 'public_starts_on', 'roster_closes_on',
        'basic_yard_on', 'dat_starts_on', 'figure_yard_on', 'exam_expected_on', 'course_teachers', 'teachers_in_use', 'course_vehicles', 'vehicles_in_use',
        'note', 'is_open', 'created_by_teacher_id',
    ];

    protected $attributes = ['is_open' => true, 'status' => 'upcoming'];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(array_keys(self::OPTIONAL_DATES), 'date'),
            ...array_fill_keys(array_keys(self::PLAN_COUNTS), 'integer'),
            'status' => TrainingCourseStatus::class, 'program' => TrainingProgram::class, 'starts_on' => 'date', 'ends_on' => 'date', 'reported_on' => 'date',
            'class_theory_students' => 'integer', 'remote_theory_students' => 'integer', 'is_open' => 'boolean',
        ];
    }

    /** Viết hoa, bỏ khoảng trắng để một khóa không bị khai thành nhiều mã. */
    public static function normalizeCode(string $code): string
    {
        return Str::upper(preg_replace('/\s+/u', '', $code) ?? $code);
    }

    /**
     * Lịch khóa hiện cho học viên, bỏ mốc chưa có ngày.
     *
     * @return list<array{label: string, date: string}>
     */
    public function studentSchedule(): array
    {
        return collect([
            'Khai giảng' => $this->public_starts_on ?? $this->starts_on,
            'Học sân thô' => $this->basic_yard_on,
            'Chạy DAT' => $this->dat_starts_on,
            'Tập sa hình' => $this->figure_yard_on,
            'Kiểm tra lý thuyết' => $this->theory_test_on,
            'Kiểm tra thực hành' => $this->practice_test_on,
            'Bế giảng' => $this->ends_on,
            'Sát hạch dự kiến' => $this->exam_expected_on,
        ])->filter()->map(fn (CarbonInterface $date, string $label): array => ['label' => $label, 'date' => $date->toDateString()])->values()->all();
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class, 'exam_school_id');
    }

    /** Lớp trong khóa. */
    public function groups(): HasMany
    {
        return $this->hasMany(TrainingGroup::class)->orderBy('name');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
