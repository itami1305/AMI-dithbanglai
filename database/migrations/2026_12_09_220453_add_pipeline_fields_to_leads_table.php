<?php

use App\Models\Lead;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('phone_normalized', 20)->nullable()->after('phone')->index();
            $table->string('email')->nullable()->after('phone_normalized')->index();
            $table->string('province', 100)->nullable()->after('email');
            $table->string('status', 20)->default('new')->after('source')->index();
            $table->foreignId('assigned_admin_id')->nullable()->after('status')->constrained('admin_users')->nullOnDelete();
            $table->dateTime('appointment_at')->nullable()->after('assigned_admin_id');
            $table->string('lost_reason', 255)->nullable()->after('appointment_at');
        });

        DB::table('leads')->select(['id', 'phone'])->orderBy('id')->each(function (object $lead): void {
            DB::table('leads')->where('id', $lead->id)->update(['phone_normalized' => Lead::normalizePhone($lead->phone)]);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_admin_id');
            $table->dropIndex(['phone_normalized']);
            $table->dropIndex(['email']);
            $table->dropIndex(['status']);
            $table->dropColumn(['phone_normalized', 'email', 'province', 'status', 'appointment_at', 'lost_reason']);
        });
    }
};
