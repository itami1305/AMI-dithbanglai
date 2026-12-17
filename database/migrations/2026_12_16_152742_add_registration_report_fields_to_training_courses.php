<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Các cột của Báo cáo đăng ký khóa đào tạo lái xe (Mẫu số 01, Thông tư 14/2025/TT-BXD). Khóa khai trước đó chưa có nên để trống được. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_courses', function (Blueprint $table): void {
            $table->string('program', 10)->nullable()->after('license_class_code');
            $table->unsignedSmallInteger('class_theory_students')->nullable()->after('ends_on');
            $table->unsignedSmallInteger('remote_theory_students')->nullable()->after('class_theory_students');
            $table->string('report_no', 50)->nullable()->after('remote_theory_students');
            $table->date('reported_on')->nullable()->after('report_no');
        });
    }

    public function down(): void
    {
        Schema::table('training_courses', fn (Blueprint $table) => $table->dropColumn(['program', 'class_theory_students', 'remote_theory_students', 'report_no', 'reported_on']));
    }
};
