<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Một bản ghi kết quả buổi học. Sửa kết quả là thêm bản mới, không ghi đè. */
class BookingResult extends Model
{
    use Auditable;

    protected $fillable = ['session_booking_id', 'version', 'present', 'hours', 'km', 'comment', 'edit_reason'];

    protected function casts(): array
    {
        return ['present' => 'boolean', 'hours' => 'float', 'km' => 'float'];
    }

    /** Câu báo sau khi lưu, dùng chung cho app và trang web. */
    public function savedMessage(): string
    {
        return match (true) {
            $this->version > 1 => 'Đã lưu bản sửa, bản cũ vẫn được giữ.',
            $this->present => 'Đã lưu. Học viên được mời đánh giá buổi học.',
            default => 'Đã lưu: học viên vắng mặt.',
        };
    }
}
