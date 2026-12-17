<?php

use App\Support\SystemLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bộ quy định khối lượng đào tạo theo ngày hiệu lực, nạp sẵn Thông tư 14/2025 và bản sửa đổi 17/2026.
 * Luật đổi thì tạo bộ mới trong Admin → Quy định đào tạo, không sửa migration này.
 */
return new class extends Migration
{
    private const NOTE_17 = 'Đối chiếu theo văn bản hợp nhất 27/VBHN-BXD. Luật không nêu tỷ lệ tham dự cho giờ cabin, đang yêu cầu đủ 100%.';

    private const NOTE_14 = 'Áp dụng cho khóa khai giảng trước 01/7/2026. Số liệu lấy từ bản đăng lại, chưa đối chiếu với bản gốc; tỷ lệ tham dự tạm lấy theo Thông tư 17/2026. Cần kiểm tra trước khi dùng cho hồ sơ chính thức.';

    public function up(): void
    {
        Schema::create('training_rule_sets', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('document_no', 100);
            $table->string('document_url', 500)->nullable();
            $table->date('effective_from')->index();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->json('metrics');
            $table->json('targets');
            $table->json('limits');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        $sets = [
            ['Quy định đào tạo từ 01/9/2025', 'Thông tư 14/2025/TT-BXD', null, '2025-09-01', self::NOTE_14, $this->targets2025()],
            ['Quy định đào tạo từ 01/7/2026', 'Thông tư 14/2025/TT-BXD, sửa đổi bởi 17/2026/TT-BXD', 'https://datafiles.chinhphu.vn/cpp/files/vbpq/2026/6/27-2026-vbhn-bxd.pdf', '2026-07-01', self::NOTE_17, $this->targets2026()],
        ];
        foreach ($sets as [$name, $document, $url, $from, $note, $targets]) {
            DB::table('training_rule_sets')->insert([
                'name' => $name, 'document_no' => $document, 'document_url' => $url, 'effective_from' => $from, 'status' => 'published', 'published_at' => now(),
                'metrics' => json_encode($this->metrics(), JSON_UNESCAPED_UNICODE), 'targets' => json_encode($targets), 'limits' => json_encode($this->limits()),
                'note' => $note, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        SystemLog::audit('data.imported', ['table' => 'training_rule_sets', 'rows' => count($sets)]);
    }

    public function down(): void
    {
        Schema::dropIfExists('training_rule_sets');
    }

    /**
     * Chỉ tiêu; tỷ lệ phải đạt (%) của ô tô và mô tô, null là chỉ theo dõi.
     *
     * @return list<array{key: string, label: string, unit: string, ratio: int|null, moto_ratio: int|null}>
     */
    private function metrics(): array
    {
        return array_map(fn (array $row): array => array_combine(['key', 'label', 'unit', 'ratio', 'moto_ratio'], $row), [
            ['theory_hours', 'Lý thuyết', 'giờ', 70, 100],
            ['practice_hours', 'Thực hành mô tô', 'giờ', null, 100],
            ['practice_km', 'Quãng đường mô tô', 'km', null, 100],
            ['yard_hours', 'Giờ sân tập', 'giờ', 100, null],
            ['yard_km', 'Km sân tập', 'km', 50, null],
            ['road_hours', 'Giờ lái trên đường', 'giờ', 50, null],
            ['road_km', 'Km DAT trên đường', 'km', 100, null],
            ['cabin_hours', 'Cabin mô phỏng', 'giờ', 100, null],
            ['night_hours', 'Lái ban đêm', 'giờ', null, null],
            ['automatic_hours', 'Lái xe số tự động', 'giờ', null, null],
        ]);
    }

    /** @return array<string, int> */
    private function limits(): array
    {
        return [
            'motorcycle_max_days' => 10, 'upgrade_max_days' => 60, 'car_max_days' => 90,
            'motorcycle_report_days' => 0, 'car_report_days' => 7,
            'session_max_hours' => 4, 'day_max_hours' => 10, 'max_average_speed' => 80,
        ];
    }

    /** @return array<string, array<string, int>> */
    private function targets2026(): array
    {
        $upgrade = fn (int $theory, int $yardHours, int $yardKm, int $roadHours, int $roadKm): array => ['theory_hours' => $theory, 'yard_hours' => $yardHours, 'yard_km' => $yardKm, 'road_hours' => $roadHours, 'road_km' => $roadKm];
        $targets = [
            'A1' => ['theory_hours' => 9, 'practice_hours' => 3],
            'A' => ['theory_hours' => 20, 'practice_hours' => 12],
            'B1' => ['theory_hours' => 36, 'practice_hours' => 8, 'practice_km' => 60],
            'B-AT' => $upgrade(136, 34, 240, 24, 710) + ['cabin_hours' => 2],
            'B-MT' => $upgrade(152, 34, 240, 40, 810) + ['cabin_hours' => 2],
            'C1' => $upgrade(152, 35, 225, 48, 825) + ['cabin_hours' => 2],
        ];
        $groups = [
            [['B>C1', 'C1>C', 'C>D1', 'D1>D2'], $upgrade(20, 4, 15, 5, 105)],
            [['C1>D1', 'C>D2', 'D2>D'], $upgrade(24, 6, 26, 8, 164)],
            [['B>C', 'B>BE', 'C1>D2', 'C>CE', 'D1>CE', 'D2>CE', 'D>CE'], $upgrade(40, 7, 30, 10, 210)],
            [['C1>C1E', 'D1>D', 'D1>D1E', 'D2>D2E', 'D>DE'], $upgrade(40, 10, 40, 17, 340)],
            [['B>D1', 'B>D2', 'C>D'], $upgrade(48, 12, 52, 15, 328)],
        ];
        foreach ($groups as [$programs, $values]) {
            $targets += array_fill_keys($programs, $values);
        }

        return $targets;
    }

    /** @return array<string, array<string, int>> */
    private function targets2025(): array
    {
        $targets = array_replace_recursive($this->targets2026(), [
            'A1' => ['theory_hours' => 10, 'practice_hours' => 2],
            'B-AT' => ['yard_hours' => 41, 'yard_km' => 290],
            'B-MT' => ['yard_hours' => 41, 'yard_km' => 290],
            'C1' => ['yard_hours' => 43, 'yard_km' => 275],
        ]);

        // D1, D2, D lên CE chỉ có từ Thông tư 17/2026.
        return array_diff_key($targets, array_flip(['D1>CE', 'D2>CE', 'D>CE']));
    }
};
