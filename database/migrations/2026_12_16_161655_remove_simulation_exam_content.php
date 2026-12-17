<?php

use App\Models\Course;
use App\Models\Tip;
use App\Models\Video;
use Illuminate\Database\Migrations\Migration;

/**
 * Sát hạch lái xe bỏ bài thi mô phỏng từ 01/07/2026: ẩn mẹo và video về bài thi này, đổi tên cabin trong quyền lợi khóa học.
 * Chỉ ẩn chứ không xóa, quản trị viên có thể xóa hẳn trong admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([Tip::class, Video::class] as $model) {
            $model::query()->where('title', 'like', '%mô phỏng%')->where('is_active', true)->get()
                ->each(fn (Tip|Video $item) => $item->update(['is_active' => false]));
        }

        Course::query()->get()->each(function (Course $course): void {
            $features = array_map(fn (string $feature): string => str_replace('cabin mô phỏng', 'cabin học lái', $feature), $course->features ?? []);
            if ($features !== ($course->features ?? [])) {
                $course->update(['features' => $features]);
            }
        });
    }

    /** Nội dung về bài thi đã bỏ nên không bật lại. */
    public function down(): void {}
};
