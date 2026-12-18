<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Enums\TeacherPosition;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSchool extends Model
{
    use Auditable, HasAddress, HasFactory;

    /** Days before a licence expiry at which the admin list starts warning. */
    public const EXPIRY_WARNING_DAYS = 30;

    public $timestamps = false;

    protected $fillable = [
        'code', 'name', 'type', 'status', 'province', 'province_code', 'ward_id', 'ward_name', 'address_detail', 'phone',
        'legal_name', 'tax_code', 'representative', 'email', 'website', 'registry_code',
        'training_license_no', 'training_license_issuer', 'training_license_issued_at', 'training_license_expires_at',
        'training_license_file', 'training_capacity',
        'exam_center_cert_no', 'exam_center_grade', 'exam_center_cert_issued_at', 'exam_center_cert_expires_at',
        'exam_center_cert_file',
        'yard_area', 'yard_ownership', 'practice_vehicle_count', 'theory_teacher_count', 'practice_teacher_count',
        'simulator_count', 'has_dat', 'verified_at', 'verified_by', 'notes',
    ];

    protected $attributes = ['type' => 'training', 'status' => 'active', 'has_dat' => false];

    protected function casts(): array
    {
        return [
            'type' => SchoolType::class,
            'status' => SchoolStatus::class,
            'training_license_issued_at' => 'date',
            'training_license_expires_at' => 'date',
            'exam_center_cert_issued_at' => 'date',
            'exam_center_cert_expires_at' => 'date',
            'has_dat' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** Prefix of codes generated for schools created without one (TT0001, TT0002, ...). */
    public const CODE_PREFIX = 'TT';

    protected static function booted(): void
    {
        static::creating(function (ExamSchool $school): void {
            if (blank($school->code)) {
                $school->code = static::nextCode();
            }
        });
    }

    /**
     * Next free generated code: the highest TT#### code plus one, padded to four digits.
     */
    public static function nextCode(): string
    {
        $last = static::query()->where('code', 'like', self::CODE_PREFIX.'%')->pluck('code')
            ->map(fn (string $code): int => preg_match('/^'.self::CODE_PREFIX.'(\d+)$/', $code, $match) ? (int) $match[1] : 0)
            ->max() ?? 0;

        return self::CODE_PREFIX.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'exam_school_id');
    }

    /** Giáo viên điều hành của trường. */
    public function managers(): HasMany
    {
        return $this->hasMany(Teacher::class)->where('position', TeacherPosition::Manager);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(TrainingVehicle::class);
    }

    public function trainingCourses(): HasMany
    {
        return $this->hasMany(TrainingCourse::class);
    }

    /**
     * License classes the school is allowed to train (and/or examine).
     */
    public function licenseClasses(): BelongsToMany
    {
        return $this->belongsToMany(LicenseClass::class, 'exam_school_license_class')->orderBy('sort_order');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'verified_by');
    }

    /**
     * Approved, operating schools: the only ones shown on the public website.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', SchoolStatus::Active->value);
    }

    /**
     * Active schools that train drivers, i.e. where a student can be enrolled.
     */
    public function scopeAcceptsStudents(Builder $query): void
    {
        $query->where('status', SchoolStatus::Active->value)->where('type', '!=', SchoolType::ExamCenter->value);
    }

    /**
     * Schools that currently meet the recorded conditions to train drivers.
     */
    public function scopeEligibleToTrain(Builder $query): void
    {
        $query->whereIn('type', [SchoolType::Training->value, SchoolType::Both->value])
            ->where('status', SchoolStatus::Active->value)
            ->whereNotNull('training_license_no')->where('training_license_no', '!=', '')
            ->where(fn (Builder $query) => $query->whereNull('training_license_expires_at')
                ->orWhereDate('training_license_expires_at', '>=', today()))
            ->whereHas('licenseClasses');
    }

    /**
     * Reasons the school cannot train drivers; empty when it can.
     *
     * @return list<string>
     */
    public function trainingIssues(): array
    {
        if (! $this->type->trains()) {
            return ['Không đăng ký đào tạo lái xe'];
        }

        return array_values(array_filter([
            $this->statusIssue(),
            blank($this->training_license_no) ? 'Chưa có số giấy phép đào tạo' : null,
            $this->expiredIssue($this->training_license_expires_at, 'Giấy phép đào tạo'),
            $this->licenseClasses->isEmpty() ? 'Chưa khai báo hạng được đào tạo' : null,
        ]));
    }

    /**
     * Reasons the school cannot run driving tests; empty when it can.
     *
     * @return list<string>
     */
    public function examIssues(): array
    {
        if (! $this->type->examines()) {
            return ['Không đăng ký trung tâm sát hạch'];
        }

        return array_values(array_filter([
            $this->statusIssue(),
            blank($this->exam_center_cert_no) ? 'Chưa có giấy chứng nhận trung tâm sát hạch' : null,
            $this->expiredIssue($this->exam_center_cert_expires_at, 'Giấy chứng nhận sát hạch'),
        ]));
    }

    public function isEligibleToTrain(): bool
    {
        return $this->trainingIssues() === [];
    }

    public function isEligibleToExamine(): bool
    {
        return $this->examIssues() === [];
    }

    /**
     * Problems that block what the school is registered for (training, exam centre or both).
     *
     * @return list<string>
     */
    public function eligibilityIssues(): array
    {
        $issues = array_merge(
            $this->type->trains() ? $this->trainingIssues() : [],
            $this->type->examines() ? $this->examIssues() : [],
        );

        return array_values(array_unique($issues));
    }

    /**
     * Licences that are still valid but expire within EXPIRY_WARNING_DAYS.
     *
     * @return list<string>
     */
    public function expiryWarnings(): array
    {
        $limit = today()->addDays(self::EXPIRY_WARNING_DAYS);
        $warnings = [];
        foreach ([
            'Giấy phép đào tạo' => $this->type->trains() ? $this->training_license_expires_at : null,
            'Giấy chứng nhận sát hạch' => $this->type->examines() ? $this->exam_center_cert_expires_at : null,
        ] as $label => $date) {
            if ($date !== null && $date->gte(today()) && $date->lte($limit)) {
                $warnings[] = "{$label} hết hạn {$date->format('d/m/Y')}";
            }
        }

        return $warnings;
    }

    private function statusIssue(): ?string
    {
        return $this->status === SchoolStatus::Active ? null : $this->status->label();
    }

    private function expiredIssue(?CarbonInterface $expiresAt, string $label): ?string
    {
        return $expiresAt !== null && $expiresAt->lt(today()) ? "{$label} hết hạn từ {$expiresAt->format('d/m/Y')}" : null;
    }
}
