<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Banner of the mobile app login screen, editable from Quản trị > Website.
     */
    public function up(): void
    {
        DB::table('site_settings')->insertOrIgnore([
            'key' => 'app_login_banner', 'type' => 'file', 'value' => json_encode('images/app-login-banner.webp'),
        ]);
    }

    public function down(): void
    {
        DB::table('site_settings')->where('key', 'app_login_banner')->delete();
    }
};
