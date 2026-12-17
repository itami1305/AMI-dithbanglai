<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ghi danh giữ bản chụp định mức và số liệu chính thức theo danh sách chỉ tiêu, thay cho ba cột km cố định.
 * Hồ sơ cũ chỉ chuyển nguyên số đang có sang dạng mới, không tự gán chương trình hay sửa chỉ tiêu.
 */
return new class extends Migration
{
    private const SETTING = 'app_exam_block_volume';

    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->string('program', 10)->nullable()->after('license_class_code');
            $table->foreignId('training_rule_set_id')->nullable()->after('program')->constrained()->restrictOnDelete();
            $table->json('requirements')->nullable()->after('training_rule_set_id');
            $table->json('official')->nullable()->after('requirements');
            $table->date('official_checked_on')->nullable()->after('official');
            $table->string('official_source', 150)->nullable()->after('official_checked_on');
            $table->string('rule_move_reason', 255)->nullable()->after('official_source');
        });
        foreach (DB::table('enrollments')->get(['id', 'dat_target_km', 'dat_official_km', 'yard_target_km']) as $row) {
            $requirements = [];
            foreach (['yard_km' => ['Km sân tập', $row->yard_target_km], 'road_km' => ['Km DAT trên đường', $row->dat_target_km]] as $key => [$label, $target]) {
                if ($target !== null) {
                    $requirements[] = ['key' => $key, 'label' => $label, 'unit' => 'km', 'law' => null, 'target' => (int) $target, 'ratio' => 100];
                }
            }
            DB::table('enrollments')->where('id', $row->id)->update([
                'requirements' => $requirements === [] ? null : json_encode($requirements, JSON_UNESCAPED_UNICODE),
                'official' => $row->dat_official_km === null ? null : json_encode(['road_km' => (float) $row->dat_official_km]),
            ]);
        }
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropColumn(['dat_target_km', 'dat_official_km', 'yard_target_km']));
        Schema::table('exam_registrations', fn (Blueprint $table) => $table->string('override_reason', 255)->nullable()->after('student_id'));

        DB::table('site_settings')->insertOrIgnore(['key' => self::SETTING, 'type' => 'boolean', 'value' => 'true']);
        DB::table('site_settings')->where('key', 'app_exam_min_progress')->delete();
    }

    public function down(): void
    {
        DB::table('site_settings')->insertOrIgnore(['key' => 'app_exam_min_progress', 'type' => 'number', 'value' => '70']);
        DB::table('site_settings')->where('key', self::SETTING)->delete();
        Schema::table('exam_registrations', fn (Blueprint $table) => $table->dropColumn('override_reason'));
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('dat_target_km')->nullable();
            $table->decimal('dat_official_km', 7, 1)->nullable();
            $table->unsignedSmallInteger('yard_target_km')->nullable();
        });
        foreach (DB::table('enrollments')->get(['id', 'requirements', 'official']) as $row) {
            $targets = array_column(json_decode($row->requirements ?? '[]', true), 'target', 'key');
            DB::table('enrollments')->where('id', $row->id)->update([
                'dat_target_km' => $targets['road_km'] ?? null, 'yard_target_km' => $targets['yard_km'] ?? null,
                'dat_official_km' => json_decode($row->official ?? '[]', true)['road_km'] ?? null,
            ]);
        }
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('training_rule_set_id');
            $table->dropColumn(['program', 'requirements', 'official', 'official_checked_on', 'official_source', 'rule_move_reason']);
        });
    }
};
