<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Types of the settings that already exist; anything else stays "json" (the previous behaviour).
     *
     * @var array<string, string>
     */
    private const TYPES = [
        'name' => 'text', 'title' => 'text', 'hotline' => 'text', 'website' => 'text',
        'description' => 'textarea', 'address' => 'textarea', 'hours' => 'textarea',
        'email' => 'email', 'zalo' => 'url',
        'hero_image' => 'file', 'intro_image' => 'file', 'header_logo' => 'file', 'footer_logo' => 'file',
    ];

    /**
     * Image settings added with this migration, so they can be changed from the admin right away.
     *
     * @var array<string, string>
     */
    private const IMAGES = [
        'hero_image' => 'assets/banner-hero.jpg',
        'intro_image' => 'images/logo-ami.webp',
        'header_logo' => 'images/logo-ami.webp',
        'footer_logo' => 'images/logo-ami.webp',
    ];

    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('type', 20)->default('json')->after('key');
        });

        foreach (self::TYPES as $key => $type) {
            DB::table('site_settings')->where('key', $key)->update(['type' => $type]);
        }

        DB::table('site_settings')->insertOrIgnore(collect(self::IMAGES)->map(fn (string $path, string $key) => [
            'key' => $key, 'type' => 'file', 'value' => json_encode($path),
        ])->values()->all());
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_keys(self::IMAGES))->delete();

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
