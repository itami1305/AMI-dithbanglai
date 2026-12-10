<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Vietnamese administrative units (34 provinces after the 2025 merger) read from assets/data.
 */
class VietnamAddress
{
    /** @var array<string, array{name: string, name_with_type: string, code: string}>|null */
    private static ?array $provinces = null;

    /** @var array<string, array{name: string, name_with_type: string, code: string, parent_code: string}>|null */
    private static ?array $wards = null;

    /** @var array<string, string>|null Folded province name (current or pre-merger) => current code. */
    private static ?array $provinceLookup = null;

    /**
     * Provinces keyed by code, sorted by name.
     *
     * @return array<string, string>
     */
    public static function provinces(): array
    {
        $names = array_map(fn (array $province): string => $province['name'], self::provinceData());
        uasort($names, fn (string $a, string $b): int => strcmp(self::sortKey($a), self::sortKey($b)));

        return $names;
    }

    /**
     * Wards of one province keyed by ward code, sorted by name.
     *
     * @return array<string, string>
     */
    public static function wards(?string $provinceCode): array
    {
        $wards = [];
        foreach (self::wardData() as $code => $ward) {
            if ($ward['parent_code'] === $provinceCode) {
                $wards[(string) $code] = $ward['name_with_type'];
            }
        }
        uasort($wards, fn (string $a, string $b): int => strcmp(self::sortKey($a), self::sortKey($b)));

        return $wards;
    }

    public static function provinceName(?string $code): ?string
    {
        return $code === null ? null : (self::provinceData()[$code]['name'] ?? null);
    }

    public static function wardName(?string $wardId): ?string
    {
        return $wardId === null ? null : (self::wardData()[$wardId]['name_with_type'] ?? null);
    }

    /**
     * Find the current province code for a name such as "Hà Nội", "Thành phố Hà Nội", "TP. Hồ Chí Minh"
     * or a pre-merger name like "Bình Dương" (mapped through provinceOld.json).
     */
    public static function provinceCodeFromName(?string $name): ?string
    {
        if (self::$provinceLookup === null) {
            self::$provinceLookup = [];
            foreach (self::load('provinceOld.json') as $old) {
                self::$provinceLookup[self::fold($old['name'])] = (string) $old['current_code'];
                self::$provinceLookup[self::fold($old['name_with_type'])] = (string) $old['current_code'];
            }
            foreach (self::provinceData() as $code => $province) {
                self::$provinceLookup[self::fold($province['name'])] = (string) $code;
                self::$provinceLookup[self::fold($province['name_with_type'])] = (string) $code;
            }
        }

        $folded = self::fold(preg_replace('/^(tp\.?|thành phố|tỉnh)\s+/iu', '', trim((string) $name)) ?? '');

        return $folded === '' ? null : (self::$provinceLookup[$folded] ?? null);
    }

    /**
     * Find a ward of the given province by its name, with or without the "Xã/Phường/Đặc khu" prefix.
     */
    public static function wardIdFromName(?string $name, ?string $provinceCode): ?string
    {
        $folded = self::fold((string) $name);
        if ($folded === '' || $provinceCode === null) {
            return null;
        }
        foreach (self::wardData() as $code => $ward) {
            if ($ward['parent_code'] === $provinceCode && in_array($folded, [self::fold($ward['name']), self::fold($ward['name_with_type'])], true)) {
                return (string) $code;
            }
        }

        return null;
    }

    public static function wardBelongsTo(?string $wardId, ?string $provinceCode): bool
    {
        return $wardId !== null && (self::wardData()[$wardId]['parent_code'] ?? null) === $provinceCode;
    }

    /**
     * Validation rules for the province / ward / detail fields of an address form.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(bool $required = false): array
    {
        return [
            'province_code' => [$required ? 'required' : 'nullable', 'string', Rule::in(array_keys(self::provinceData()))],
            'ward_id' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! self::wardBelongsTo((string) $value, request()->input('province_code'))) {
                    $fail('Xã/phường không thuộc tỉnh/thành đã chọn.');
                }
            }],
            'address_detail' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Resolve validated codes into the stored columns, taking names from the data set rather than the request.
     *
     * @param  array<string, mixed>  $data
     * @return array{province_code: ?string, province: ?string, ward_id: ?string, ward_name: ?string, address_detail: ?string}
     */
    public static function attributes(array $data): array
    {
        $provinceCode = $data['province_code'] ?? null;
        $wardId = $provinceCode ? ($data['ward_id'] ?? null) : null;
        $detail = trim((string) ($data['address_detail'] ?? ''));

        return [
            'province_code' => $provinceCode,
            'province' => self::provinceName($provinceCode),
            'ward_id' => $wardId,
            'ward_name' => self::wardName($wardId),
            'address_detail' => $detail === '' ? null : $detail,
        ];
    }

    private static function fold(string $text): string
    {
        return Str::lower(trim(preg_replace('/\s+/u', ' ', $text) ?? $text));
    }

    /**
     * Sort by name without the "Xã/Phường/Đặc khu" prefix and without diacritics.
     */
    private static function sortKey(string $name): string
    {
        return Str::lower(Str::ascii(preg_replace('/^(Xã|Phường|Đặc khu)\s+/u', '', $name) ?? $name));
    }

    /**
     * @return array<string, array{name: string, name_with_type: string, code: string}>
     */
    private static function provinceData(): array
    {
        return self::$provinces ??= self::load('province.json');
    }

    /**
     * @return array<string, array{name: string, name_with_type: string, code: string, parent_code: string}>
     */
    private static function wardData(): array
    {
        return self::$wards ??= self::load('ward.json');
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function load(string $file): array
    {
        return json_decode((string) file_get_contents(base_path('assets/data/'.$file)), true, flags: JSON_THROW_ON_ERROR);
    }
}
