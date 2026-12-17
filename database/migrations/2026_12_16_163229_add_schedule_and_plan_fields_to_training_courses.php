<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Phần còn lại của form khóa: quyết định khai giảng, kế hoạch đào tạo (Mẫu số 03) và lịch hiện cho học viên. */
return new class extends Migration
{
    private const DATES = [
        'decided_on', 'theory_test_on', 'practice_test_on', 'public_starts_on', 'roster_closes_on',
        'basic_yard_on', 'dat_starts_on', 'figure_yard_on', 'exam_expected_on',
    ];

    private const COUNTS = ['course_teachers', 'teachers_in_use', 'course_vehicles', 'vehicles_in_use'];

    public function up(): void
    {
        Schema::table('training_courses', function (Blueprint $table): void {
            $table->string('name', 150)->nullable()->after('code');
            $table->string('status', 20)->default('upcoming')->after('name')->index();
            $table->string('decision_no', 50)->nullable();
            foreach (self::DATES as $column) {
                $table->date($column)->nullable();
            }
            foreach (self::COUNTS as $column) {
                $table->unsignedSmallInteger($column)->nullable();
            }
            $table->string('note', 1000)->nullable();
        });

        DB::table('training_courses')->whereDate('starts_on', '<=', today())->update(['status' => 'studying']);
    }

    public function down(): void
    {
        Schema::table('training_courses', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropColumn(['name', 'status', 'decision_no', 'note', ...self::DATES, ...self::COUNTS]);
        });
    }
};
