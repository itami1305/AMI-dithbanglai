<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('exam_schedules');

        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_school_id')->constrained('exam_schools')->cascadeOnDelete();
            $table->date('date')->index();
            $table->json('license_classes');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schedules');

        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('province', 100);
            $table->string('center', 200);
            $table->string('address', 300);
            $table->json('license_classes');
        });
    }
};
