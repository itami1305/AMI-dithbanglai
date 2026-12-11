<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    use Auditable;

    /** @use HasFactory<StudentFactory> */
    use HasAddress, HasFactory;

    public const STATUSES = [
        'new' => 'Mới',
    ];

    protected $fillable = [
        'lead_id', 'name', 'phone', 'phone_normalized', 'email', 'province', 'province_code', 'ward_id', 'ward_name', 'address_detail', 'license_interest', 'status', 'created_by_admin_id',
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
