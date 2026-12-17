<?php

namespace App\Enums;

/**
 * Chương trình đào tạo lái xe theo Điều 5, 6, 7 Thông tư 14/2025/TT-BXD (hợp nhất tại 27/VBHN-BXD).
 * Định mức, số ngày và hạn báo cáo nằm trong bộ quy định theo ngày hiệu lực (App\Models\TrainingRuleSet).
 * Nhóm ô tô gồm danh mục "Hạng đào tạo" khi truyền dữ liệu về Cục Đường bộ Việt Nam và D1, D2, D lên CE (bổ sung từ 07/2026).
 */
enum TrainingProgram: string
{
    case A1 = 'A1';
    case A = 'A';
    case B1 = 'B1';
    case BAutomatic = 'B-AT';
    case BManual = 'B-MT';
    case C1 = 'C1';
    case BToC1 = 'B>C1';
    case BToC = 'B>C';
    case BToD1 = 'B>D1';
    case BToD2 = 'B>D2';
    case BToBE = 'B>BE';
    case C1ToC = 'C1>C';
    case C1ToD1 = 'C1>D1';
    case C1ToD2 = 'C1>D2';
    case C1ToC1E = 'C1>C1E';
    case CToD1 = 'C>D1';
    case CToD2 = 'C>D2';
    case CToD = 'C>D';
    case CToCE = 'C>CE';
    case D1ToD2 = 'D1>D2';
    case D1ToD = 'D1>D';
    case D1ToD1E = 'D1>D1E';
    case D2ToD = 'D2>D';
    case D2ToD2E = 'D2>D2E';
    case DToDE = 'D>DE';
    case D1ToCE = 'D1>CE';
    case D2ToCE = 'D2>CE';
    case DToCE = 'D>CE';

    public function isUpgrade(): bool
    {
        return str_contains($this->value, '>');
    }

    /** Hạng giấy phép học viên nhận được sau khóa. */
    public function licenseClass(): string
    {
        return match (true) {
            $this->isUpgrade() => substr($this->value, strpos($this->value, '>') + 1),
            $this === self::BAutomatic, $this === self::BManual => 'B',
            default => $this->value,
        };
    }

    public function label(): string
    {
        return match (true) {
            $this->isUpgrade() => str_replace('>', ' lên ', $this->value),
            $this === self::BAutomatic => 'B số tự động',
            $this === self::BManual => 'B số cơ khí',
            default => $this->value,
        };
    }

    /** Nhóm giới hạn trong bộ quy định: motorcycle | upgrade | car. */
    public function group(): string
    {
        return match (true) {
            $this->isMotorcycle() => 'motorcycle',
            $this->isUpgrade() => 'upgrade',
            default => 'car',
        };
    }

    /** Nhóm học theo Điều 5: mô tô được "tự học", ô tô thì "từ xa / tự học có hướng dẫn". */
    public function isMotorcycle(): bool
    {
        return in_array($this, [self::A1, self::A, self::B1], true);
    }

    /**
     * Chương trình cấp ra một trong các hạng đã cho.
     *
     * @param  array<int, string>  $licenseClasses
     * @return list<self>
     */
    public static function forClasses(array $licenseClasses): array
    {
        return array_values(array_filter(self::cases(), fn (self $program): bool => in_array($program->licenseClass(), $licenseClasses, true)));
    }
}
