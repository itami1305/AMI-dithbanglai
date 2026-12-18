<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Xe tập lái của trường, gắn được vào ca dạy để chặn trùng xe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plate', 20);
            $table->string('name', 100)->nullable();
            $table->string('license_class_code', 10);
            $table->string('transmission', 20);
            $table->string('status', 20)->default('active');
            $table->string('permit_no', 50)->nullable();
            $table->date('permit_expires_on')->nullable();
            $table->date('inspection_expires_on')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['exam_school_id', 'plate']);
        });

        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->foreignId('training_vehicle_id')->nullable()->after('teacher_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('training_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('training_vehicle_id'));
        Schema::dropIfExists('training_vehicles');
    }
};
