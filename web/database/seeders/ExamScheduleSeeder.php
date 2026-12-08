<?php

namespace Database\Seeders;

use App\Models\ExamSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExamScheduleSeeder extends Seeder
{
    public function run(): void
    {
        if (ExamSchedule::exists()) {
            return;
        }

        DB::transaction(function () {
            foreach (config('schedule') as $item) {
                ExamSchedule::create([
                    'date' => $item['date'],
                    'province' => $item['province'],
                    'center' => $item['center'],
                    'address' => $item['address'],
                    'license_classes' => $item['categories'],
                ]);
            }
        });
    }
}
