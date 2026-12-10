<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_applications', function (Blueprint $table) {
            $table->id();
            $table->string('school_name', 200);
            $table->string('type', 20);
            $table->string('contact_name', 100);
            $table->string('contact_title', 100)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('province_code', 10)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('ward_id', 10)->nullable();
            $table->string('ward_name', 100)->nullable();
            $table->string('address_detail', 255)->nullable();
            $table->string('training_license_no', 50)->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->string('admin_note', 1000)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_applications');
    }
};
