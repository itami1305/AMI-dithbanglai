<?php

use App\Support\VietnamAddress;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->renameColumn('address', 'address_detail');
        });
        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->string('province_code', 10)->nullable()->after('province')->index();
            $table->string('ward_id', 10)->nullable()->after('province_code');
            $table->string('ward_name', 100)->nullable()->after('ward_id');
        });

        // Map existing free-text provinces (including pre-merger names) to the current data set.
        DB::table('exam_schools')->select(['id', 'province'])->orderBy('id')->each(function (object $school): void {
            $code = VietnamAddress::provinceCodeFromName($school->province);
            if ($code !== null) {
                DB::table('exam_schools')->where('id', $school->id)
                    ->update(['province_code' => $code, 'province' => VietnamAddress::provinceName($code)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->dropIndex(['province_code']);
            $table->dropColumn(['province_code', 'ward_id', 'ward_name']);
        });
        Schema::table('exam_schools', function (Blueprint $table): void {
            $table->renameColumn('address_detail', 'address');
        });
    }
};
