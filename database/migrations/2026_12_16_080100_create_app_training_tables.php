<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** App di động: ca dạy, lượt đặt, kết quả từng buổi (nhiều bản) và đánh giá. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('content', 200)->nullable();
            $table->string('location', 200);
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedSmallInteger('cancel_hours')->default(12);
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['teacher_id', 'starts_at']);
        });

        Schema::create('session_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('status_note')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });

        Schema::create('booking_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->boolean('present');
            $table->decimal('hours', 4, 1)->nullable();
            $table->decimal('km', 6, 1)->nullable();
            $table->string('comment', 1000)->nullable();
            $table->string('edit_reason')->nullable();
            $table->timestamps();
            $table->unique(['session_booking_id', 'version']);
        });

        Schema::create('session_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->json('criteria')->nullable();
            $table->string('comment', 1000)->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->string('moderation_note')->nullable();
            $table->string('report_reason', 500)->nullable();
            $table->dateTime('reported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['session_reviews', 'booking_results', 'session_bookings', 'training_sessions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
