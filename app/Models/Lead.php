<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    use Auditable;

    /** @use HasFactory<LeadFactory> */
    use HasAddress, HasFactory;

    /** Lead an admin entered by hand (phone call, walk-in, referral...). */
    public const SOURCE_MANUAL = 'manual';

    /** Lead sent from the mobile app before logging in. */
    public const SOURCE_APP = 'app';

    /** Web forms a lead can come from; all of them count as a "Yêu cầu web". */
    public const WEB_FORMS = [
        'contact' => 'Trang liên hệ',
        'modal' => 'Popup đăng ký',
        'register' => 'Form đăng ký khóa học',
        'school' => 'Form đăng ký trường',
        'web' => 'Website',
        self::SOURCE_APP => 'App di động',
    ];

    protected $fillable = [
        'name', 'phone', 'email', 'province', 'province_code', 'ward_id', 'ward_name', 'address_detail', 'interest', 'course', 'package', 'exam_school_id', 'note', 'source', 'idempotency_key',
        'status', 'assigned_admin_id', 'appointment_at', 'lost_reason',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'appointment_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Lead $lead): void {
            if ($lead->isDirty('phone') || $lead->phone_normalized === null) {
                $lead->phone_normalized = static::normalizePhone($lead->phone);
            }
            if ($lead->isDirty('email')) {
                $lead->email = $lead->email === null || trim($lead->email) === '' ? null : mb_strtolower(trim($lead->email));
            }
        });
    }

    /**
     * Reduce a Vietnamese phone number to digits with a leading 0, so "+84 912.345.678" and "0912345678" match.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'assigned_admin_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('created_at')->latest('id');
    }

    /** Ba ghi chú tiến trình mới nhất – dùng cho danh sách lead. */
    public function latestNotes(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->where('type', 'note')->latest('created_at')->latest('id')->limit(3);
    }

    /** Ba hoạt động (ghi chú + log hệ thống) mới nhất – dùng cho danh sách lead. */
    public function latestActivities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('created_at')->latest('id')->limit(3);
    }

    /**
     * Partner school the learner picked on the public school registration form.
     */
    public function examSchool(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Other leads sharing this lead's normalized phone or email.
     *
     * @return Builder<Lead>
     */
    public function duplicates(): Builder
    {
        return static::query()->whereKeyNot($this->getKey())->where(function (Builder $query): void {
            $query->where('phone_normalized', $this->phone_normalized);
            if ($this->email !== null) {
                $query->orWhere('email', $this->email);
            }
        });
    }

    public function isManual(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }

    public function sourceLabel(): string
    {
        return $this->isManual() ? 'Tự tạo' : 'Yêu cầu web';
    }

    /**
     * Which web form the lead came from, or null for manual leads.
     */
    public function webFormLabel(): ?string
    {
        return $this->isManual() ? null : (self::WEB_FORMS[$this->source] ?? $this->source);
    }

    public function isConverted(): bool
    {
        return $this->student()->exists();
    }

    public function log(string $type, ?string $body, ?AdminUser $admin): LeadActivity
    {
        return $this->activities()->create(['type' => $type, 'body' => $body, 'admin_user_id' => $admin?->id]);
    }
}
