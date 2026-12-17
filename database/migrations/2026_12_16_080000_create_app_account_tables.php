<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** App di động: tài khoản học viên/giáo viên, token Sanctum, ghi danh, thông báo và log lỗi gửi từ app. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->date('birth_date')->nullable()->after('name');
            $table->string('id_number', 12)->nullable()->after('birth_date');
        });

        Schema::create('teachers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_school_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->json('license_classes');
            $table->string('vehicle_plate', 20)->nullable();
            $table->string('vehicle_type', 50)->nullable();
            $table->string('training_ground', 150)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('status_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('app_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 10);
            $table->string('phone', 20);
            $table->string('password');
            $table->foreignId('student_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            $table->unique(['role', 'phone']);
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('exam_school_id')->constrained()->restrictOnDelete();
            $table->string('license_class_code', 10);
            $table->string('course_code', 30)->nullable();
            $table->string('status', 20)->default('studying');
            $table->unsignedSmallInteger('session_quota')->nullable();
            $table->unsignedSmallInteger('dat_target_km')->nullable();
            $table->decimal('dat_official_km', 7, 1)->nullable();
            $table->unsignedSmallInteger('yard_target_km')->nullable();
            $table->date('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('app_account_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('body', 500);
            $table->string('link', 100)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['app_account_id', 'read_at']);
        });

        Schema::create('app_client_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('client_id')->unique();
            $table->foreignId('app_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('level', 10);
            $table->string('code', 60);
            $table->string('message', 1000);
            $table->string('screen', 150)->nullable();
            $table->string('action', 150)->nullable();
            $table->string('request_id', 40)->nullable();
            $table->string('platform', 60)->nullable();
            $table->string('app_version', 20)->nullable();
            $table->text('stack')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['app_client_logs', 'app_notifications', 'enrollments', 'personal_access_tokens', 'app_accounts', 'teachers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn(['birth_date', 'id_number']));
    }
};
