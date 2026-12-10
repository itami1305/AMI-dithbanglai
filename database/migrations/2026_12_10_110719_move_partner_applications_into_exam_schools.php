<?php

use App\Models\ExamSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partner registrations now live in exam_schools with the "pending" status;
 * existing requests become schools and the separate table goes away.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partner_applications')) {
            return;
        }

        DB::table('partner_applications')->orderBy('id')->each(function (object $row): void {
            $contact = $row->contact_name.($row->contact_title ? " ({$row->contact_title})" : '');

            ExamSchool::create([
                'name' => $row->school_name,
                'type' => $row->type,
                'status' => match ($row->status) {
                    'approved' => 'active',
                    'rejected' => 'closed',
                    default => 'pending',
                },
                'representative' => $row->contact_name,
                'phone' => $row->phone,
                'email' => $row->email,
                'province_code' => $row->province_code,
                'province' => $row->province,
                'ward_id' => $row->ward_id,
                'ward_name' => $row->ward_name,
                'address_detail' => $row->address_detail,
                'training_license_no' => $row->training_license_no,
                'notes' => implode("\n", array_filter([
                    'Đăng ký đối tác qua website ngày '.Carbon::parse($row->created_at)->format('d/m/Y H:i').'.',
                    "Người liên hệ: {$contact}.",
                    $row->note ? 'Lời nhắn: '.$row->note : null,
                    $row->admin_note ? 'Ghi chú xử lý: '.$row->admin_note : null,
                ])),
            ]);
        });

        Schema::drop('partner_applications');
    }

    public function down(): void
    {
        Schema::create('partner_applications', function (Blueprint $table) {
            $table->id();
            $table->string('school_name', 200);
            $table->string('type', 20);
            $table->string('contact_name', 100);
            $table->string('contact_title', 100)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('province_code', 10)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('ward_id', 10)->nullable();
            $table->string('ward_name', 100)->nullable();
            $table->string('address_detail', 255)->nullable();
            $table->string('training_license_no', 50)->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->string('admin_note', 1000)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }
};
