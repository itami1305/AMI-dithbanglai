<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/** Tài khoản đăng nhập app, gắn cố định với một hồ sơ học viên hoặc một giáo viên. */
class AppAccount extends Authenticatable
{
    use Auditable, HasApiTokens;

    public const STUDENT = 'student';

    public const TEACHER = 'teacher';

    protected $fillable = ['role', 'phone', 'password', 'student_id', 'teacher_id', 'is_active', 'last_login_at'];

    protected $hidden = ['password'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (AppAccount $account): void {
            $account->phone = Lead::normalizePhone($account->phone);
        });

        // Đổi mật khẩu hoặc khóa tài khoản thì các phiên khác hết hiệu lực.
        static::updated(function (AppAccount $account): void {
            if ($account->wasChanged('password') || ($account->wasChanged('is_active') && ! $account->is_active)) {
                $current = $account->currentAccessToken();
                $account->tokens()->when($current, fn ($query) => $query->whereKeyNot($current->getKey()))->delete();
            }
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function displayName(): string
    {
        return $this->student?->name ?? $this->teacher?->name ?? $this->phone;
    }
}
