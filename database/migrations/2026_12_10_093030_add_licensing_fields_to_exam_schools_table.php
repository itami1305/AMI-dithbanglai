<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Licensing, facility and verification data used to decide whether a school may train or examine drivers.
     */
    public function up(): void
    {
        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->string('type', 20)->default('training')->after('name')->index();
            $table->string('status', 20)->default('active')->after('type')->index();

            $table->string('legal_name', 200)->nullable()->after('phone');
            $table->string('tax_code', 20)->nullable()->after('legal_name');
            $table->string('representative', 100)->nullable()->after('tax_code');
            $table->string('email', 150)->nullable()->after('representative');
            $table->string('website', 200)->nullable()->after('email');
            $table->string('registry_code', 50)->nullable()->after('website');

            $table->string('training_license_no', 100)->nullable();
            $table->string('training_license_issuer', 150)->nullable();
            $table->date('training_license_issued_at')->nullable();
            $table->date('training_license_expires_at')->nullable()->index();
            $table->string('training_license_file', 255)->nullable();
            $table->unsignedInteger('training_capacity')->nullable();

            $table->string('exam_center_cert_no', 100)->nullable();
            $table->unsignedTinyInteger('exam_center_grade')->nullable();
            $table->date('exam_center_cert_issued_at')->nullable();
            $table->date('exam_center_cert_expires_at')->nullable()->index();
            $table->string('exam_center_cert_file', 255)->nullable();

            $table->unsignedInteger('yard_area')->nullable();
            $table->string('yard_ownership', 20)->nullable();
            $table->unsignedSmallInteger('practice_vehicle_count')->nullable();
            $table->unsignedSmallInteger('theory_teacher_count')->nullable();
            $table->unsignedSmallInteger('practice_teacher_count')->nullable();
            $table->unsignedSmallInteger('simulator_count')->nullable();
            $table->boolean('has_dat')->default(false);

            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->text('notes')->nullable();
        });

        Schema::create('exam_school_license_class', function (Blueprint $table): void {
            $table->foreignId('exam_school_id')->constrained('exam_schools')->cascadeOnDelete();
            $table->foreignId('license_class_id')->constrained('license_classes')->cascadeOnDelete();
            $table->primary(['exam_school_id', 'license_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_school_license_class');

        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropIndex(['type']);
            $table->dropIndex(['status']);
            $table->dropIndex(['training_license_expires_at']);
            $table->dropIndex(['exam_center_cert_expires_at']);
            $table->dropColumn([
                'type', 'status', 'legal_name', 'tax_code', 'representative', 'email', 'website', 'registry_code',
                'training_license_no', 'training_license_issuer', 'training_license_issued_at', 'training_license_expires_at',
                'training_license_file', 'training_capacity', 'exam_center_cert_no', 'exam_center_grade',
                'exam_center_cert_issued_at', 'exam_center_cert_expires_at', 'exam_center_cert_file', 'yard_area',
                'yard_ownership', 'practice_vehicle_count', 'theory_teacher_count', 'practice_teacher_count',
                'simulator_count', 'has_dat', 'verified_at', 'notes',
            ]);
        });
    }
};
