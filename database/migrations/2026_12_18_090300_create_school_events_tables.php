<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buổi chạy chip và đợt thi tốt nghiệp do trường tổ chức. Khác exam_events (kỳ sát hạch, AMI duyệt). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('name', 150);
            $table->string('license_class_code', 10)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('location', 200);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->unsignedSmallInteger('vehicle_count')->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();
            $table->timestamps();
            $table->index(['exam_school_id', 'kind', 'starts_at']);
        });

        Schema::create('school_event_students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('result', 20)->nullable();
            $table->string('edit_reason', 255)->nullable();
            $table->timestamps();
            $table->unique(['school_event_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_event_students');
        Schema::dropIfExists('school_events');
    }
};
