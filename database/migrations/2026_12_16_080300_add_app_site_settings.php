<?php

use App\Support\AppSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Cấu hình app sửa được trong Admin → Website. Chỉ thêm khóa còn thiếu. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (AppSettings::DEFAULTS as $key => [$type, $value]) {
            DB::table('site_settings')->insertOrIgnore(['key' => $key, 'type' => $type->value, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_keys(AppSettings::DEFAULTS))->delete();
    }
};
