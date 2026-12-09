<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schools', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->string('province', 100)->index();
            $table->string('address', 300);
            $table->string('phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schools');
    }
};
