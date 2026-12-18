<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lớp trong khóa đào tạo; mỗi ghi danh thuộc tối đa một lớp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['training_course_id', 'name']);
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->foreignId('training_group_id')->nullable()->after('training_course_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropConstrainedForeignId('training_group_id'));
        Schema::dropIfExists('training_groups');
    }
};
