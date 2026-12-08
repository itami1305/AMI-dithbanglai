<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->json('value');
        });

        Schema::create('license_classes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('description', 255);
            $table->string('question_set_code', 10);
            $table->unsignedSmallInteger('total');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedSmallInteger('pass_score');
            $table->unsignedSmallInteger('critical_count')->default(1);
            $table->json('structure');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('title', 150);
            $table->string('kicker', 150);
            $table->string('icon', 50);
            $table->boolean('featured')->default(false);
            $table->string('button_label', 100);
            $table->string('description', 500);
            $table->string('seo_description', 300);
            $table->string('price_note', 300)->nullable();
            $table->json('features');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('course_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->string('description', 500);
            $table->boolean('featured')->default(false);
            $table->string('theme', 10)->default('light');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('original_amount')->nullable();
            $table->string('unit', 20)->default('khóa');
            $table->json('benefit_groups');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unique(['course_id', 'code']);
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->unsignedTinyInteger('number')->primary();
            $table->string('name', 200);
        });

        Schema::create('question_sets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('short_label', 30);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->unsignedSmallInteger('number')->primary();
            $table->unsignedTinyInteger('chapter_number');
            $table->string('slug', 200)->unique();
            $table->text('text');
            $table->json('options');
            $table->unsignedTinyInteger('correct_index');
            $table->string('image', 100)->nullable();
            $table->text('tip')->nullable();
            $table->text('explanation')->nullable();
            $table->string('explanation_status', 10)->nullable();
            $table->timestamps();
            $table->foreign('chapter_number')->references('number')->on('chapters');
        });

        Schema::create('question_set_question', function (Blueprint $table) {
            $table->foreignId('question_set_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_number');
            $table->boolean('is_critical')->default(false);
            $table->primary(['question_set_id', 'question_number']);
            $table->foreign('question_number')->references('number')->on('questions')->cascadeOnDelete();
        });

        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('province', 100);
            $table->string('center', 200);
            $table->string('address', 300);
            $table->json('license_classes');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('idempotency_key', 36)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });

        foreach (['exam_schedules', 'question_set_question', 'questions', 'question_sets', 'chapters', 'course_packages', 'courses', 'license_classes', 'site_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
