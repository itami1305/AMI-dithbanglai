<?php

use App\Support\SystemLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Đổi tên chỉ tiêu "Cabin mô phỏng" thành "Cabin học lái" để không nhầm với bài thi mô phỏng đã bỏ.
 * Chỉ đổi chữ hiển thị trong bộ quy định và bản chụp định mức, không đổi số giờ.
 */
return new class extends Migration
{
    private const OLD = 'Cabin mô phỏng';

    private const NEW = 'Cabin học lái';

    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    private function rename(string $from, string $to): void
    {
        foreach (['training_rule_sets' => 'metrics', 'enrollments' => 'requirements'] as $table => $column) {
            $changed = [];
            DB::table($table)->whereNotNull($column)->select(['id', $column])->chunkById(200, function ($rows) use ($table, $column, $from, $to, &$changed): void {
                foreach ($rows as $row) {
                    $items = json_decode($row->{$column}, true) ?? [];
                    $renamed = array_map(fn (array $item): array => $item['key'] === 'cabin_hours' && $item['label'] === $from ? ['label' => $to] + $item : $item, $items);
                    if ($renamed !== $items) {
                        DB::table($table)->where('id', $row->id)->update([$column => json_encode($renamed, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)]);
                        $changed[] = $row->id;
                    }
                }
            });
            if ($changed !== []) {
                SystemLog::audit('data.updated', ['table' => $table, 'ids' => $changed, 'changes' => ['cabin_hours.label' => [$from, $to]]]);
            }
        }
    }
};
