<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** App di động: ôn lý thuyết, thi thử, giấy tờ, học phí và kỳ thi của học viên. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_number');
            $table->boolean('is_correct');
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamps();
            $table->unique(['student_id', 'question_number']);
            $table->foreign('question_number')->references('number')->on('questions')->cascadeOnDelete();
        });

        Schema::create('mock_exams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('license_class_code', 10);
            $table->json('questions');
            $table->json('answers')->nullable();
            $table->unsignedSmallInteger('total');
            $table->unsignedSmallInteger('pass_score');
            $table->unsignedSmallInteger('score')->nullable();
            $table->boolean('critical_failed')->nullable();
            $table->boolean('passed')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'submitted_at']);
        });

        Schema::create('student_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file', 200);
            $table->string('status', 20)->default('pending');
            $table->string('review_note')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'type']);
        });

        Schema::create('student_charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->bigInteger('amount');
            $table->timestamps();
        });

        Schema::create('student_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('amount');
            $table->date('due_date');
            $table->timestamps();
        });

        Schema::create('student_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->date('paid_at');
            $table->string('method', 20);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_school_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('license_class_code', 10);
            $table->dateTime('starts_at')->index();
            $table->string('location', 200);
            $table->string('status', 20)->default('pending');
            $table->string('status_note')->nullable();
            $table->foreignId('created_by_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->json('results')->nullable();
            $table->unsignedTinyInteger('last_reminder_days')->nullable();
            $table->timestamps();
            $table->unique(['exam_event_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['exam_registrations', 'exam_events', 'student_payments', 'student_installments', 'student_charges', 'student_documents', 'mock_exams', 'question_progress'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
