<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gói đã bán của khoản phải đóng, để đối chiếu và báo cáo. Số tiền vẫn là số lúc chốt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_charges', function (Blueprint $table): void {
            $table->foreignId('course_package_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_charges', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('course_package_id');
        });
    }
};
