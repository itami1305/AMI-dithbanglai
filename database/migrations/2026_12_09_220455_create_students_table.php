<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('phone_normalized', 20)->index();
            $table->string('email')->nullable()->index();
            $table->string('province', 100)->nullable();
            $table->string('license_interest', 100)->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
