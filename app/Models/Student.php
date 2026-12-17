<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use Auditable;

    /** @use HasFactory<StudentFactory> */
    use HasAddress, HasFactory;

    public const STATUSES = [
        'new' => 'Mới',
    ];

    protected $fillable = [
        'lead_id', 'name', 'birth_date', 'id_number', 'phone', 'phone_normalized', 'email', 'province', 'province_code', 'ward_id', 'ward_name', 'address_detail', 'license_interest', 'status', 'created_by_admin_id',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            $student->phone_normalized = Lead::normalizePhone($student->phone);
        });
    }

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function account(): HasOne
    {
        return $this->hasOne(AppAccount::class);
    }

    public function enrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(SessionBooking::class);
    }

    public function questionProgress(): HasMany
    {
        return $this->hasMany(QuestionProgress::class);
    }

    public function mockExams(): HasMany
    {
        return $this->hasMany(MockExam::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(StudentCharge::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class)->orderBy('due_date')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class)->orderByDesc('paid_at')->orderByDesc('id');
    }

    public function examRegistrations(): HasMany
    {
        return $this->hasMany(ExamRegistration::class);
    }

    /** Chưa có khoản phải đóng nào là "chưa lập học phí", khác với "không nợ". */
    public function hasTuition(): bool
    {
        return $this->charges()->exists();
    }

    /** Còn nợ = tổng phải đóng trừ tổng đã đóng, không âm. */
    public function debt(): int
    {
        return max(0, (int) $this->charges()->sum('amount') - (int) $this->payments()->sum('amount'));
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by_admin_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
