<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Faded background photo of the homepage intro band, editable from Quản trị > Website.
     */
    public function up(): void
    {
        DB::table('site_settings')->insertOrIgnore([
            'key' => 'intro_background', 'type' => 'file', 'value' => json_encode('images/hero-1120.webp'),
        ]);
    }

    public function down(): void
    {
        DB::table('site_settings')->where('key', 'intro_background')->delete();
    }
};
