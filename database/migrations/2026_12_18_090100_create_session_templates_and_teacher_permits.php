<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Giấy phép dạy lái, ca mẫu hằng tuần và ngày nghỉ của giáo viên. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $table->string('teaching_permit_no', 50)->nullable()->after('training_ground');
            $table->date('teaching_permit_expires_on')->nullable()->after('teaching_permit_no');
        });

        Schema::create('session_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->string('start', 5);
            $table->string('end', 5);
            $table->string('type', 20);
            $table->string('content', 200)->nullable();
            $table->string('location', 200);
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedSmallInteger('cancel_hours')->default(12);
            $table->timestamps();
        });

        Schema::create('teacher_days_off', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('reason', 200)->nullable();
            $table->timestamps();
            $table->unique(['teacher_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_days_off');
        Schema::dropIfExists('session_templates');
        Schema::table('teachers', fn (Blueprint $table) => $table->dropColumn(['teaching_permit_no', 'teaching_permit_expires_on']));
    }
};
