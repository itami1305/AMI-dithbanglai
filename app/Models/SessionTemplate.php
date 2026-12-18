<?php

namespace App\Models;

use App\Enums\TrainingType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ca mẫu lặp hằng tuần của giáo viên, dùng để mở ca hàng loạt. */
class SessionTemplate extends Model
{
    use Auditable;

    /** Thứ trong tuần theo ISO: 1 là thứ Hai. */
    public const WEEKDAYS = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ nhật'];

    protected $fillable = ['teacher_id', 'training_vehicle_id', 'weekday', 'start', 'end', 'type', 'content', 'location', 'capacity', 'cancel_hours'];

    protected function casts(): array
    {
        return ['type' => TrainingType::class, 'weekday' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TrainingVehicle::class, 'training_vehicle_id');
    }
}
