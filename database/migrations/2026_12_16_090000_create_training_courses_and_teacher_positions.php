<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Khóa đào tạo do giáo viên điều hành của trường khai, và vai trò điều hành / dạy của giáo viên. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $table->string('position', 20)->default('instructor')->after('exam_school_id')->index();
            $table->foreignId('reviewed_by_teacher_id')->nullable()->after('approved_by_admin_id')->constrained('teachers')->nullOnDelete();
        });

        Schema::create('training_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_school_id')->constrained()->restrictOnDelete();
            $table->string('license_class_code', 10);
            $table->string('code', 30);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_open')->default(true);
            $table->foreignId('created_by_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_school_id', 'code']);
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->foreignId('training_course_id')->nullable()->after('license_class_code')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropConstrainedForeignId('training_course_id'));
        Schema::dropIfExists('training_courses');
        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by_teacher_id');
            $table->dropIndex(['position']);
            $table->dropColumn('position');
        });
    }
};
