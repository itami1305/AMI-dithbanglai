<?php

namespace App\Enums;

/** Buổi do trường tổ chức cho nhiều học viên. Giá trị dùng luôn trong đường dẫn trang giáo viên. */
enum SchoolEventKind: string
{
    case Chip = 'chay-chip';
    case Graduation = 'thi-tot-nghiep';

    public function label(): string
    {
        return $this === self::Chip ? 'Chạy chip' : 'Thi tốt nghiệp';
    }

    /** Tên một lần tổ chức, dùng giữa câu. */
    public function unit(): string
    {
        return $this === self::Chip ? 'buổi chạy chip' : 'đợt thi tốt nghiệp';
    }

    /** @return array<string, string> kết quả ghi được => nhãn */
    public function results(): array
    {
        return $this === self::Chip
            ? ['present' => 'Có mặt', 'absent' => 'Vắng']
            : ['passed' => 'Đỗ', 'failed' => 'Trượt', 'absent' => 'Vắng'];
    }
}
