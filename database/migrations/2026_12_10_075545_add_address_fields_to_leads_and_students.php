<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['leads', 'students'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('province_code', 10)->nullable()->after('province');
                $table->string('ward_id', 10)->nullable()->after('province_code');
                $table->string('ward_name', 100)->nullable()->after('ward_id');
                $table->string('address_detail')->nullable()->after('ward_name');
            });
        }
    }

    public function down(): void
    {
        foreach (['leads', 'students'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn(['province_code', 'ward_id', 'ward_name', 'address_detail']);
            });
        }
    }
};
