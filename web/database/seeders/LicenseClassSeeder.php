<?php

namespace Database\Seeders;

use App\Models\LicenseClass;
use App\Services\ExamBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LicenseClassSeeder extends Seeder
{
    public function run(ExamBuilder $builder): void
    {
        if (LicenseClass::exists()) {
            return;
        }

        DB::transaction(function () use ($builder) {
            $order = 0;

            foreach (config('quiz.classes') as $code => $class) {
                $structure = [];

                foreach ($builder->distribute($class) as $topic => $count) {
                    $structure[] = ['chapters' => config("quiz.topics.{$topic}"), 'count' => $count];
                }

                LicenseClass::create([
                    'code' => $code,
                    'name' => $class['name'],
                    'description' => $class['desc'],
                    'question_set_code' => $class['bank'],
                    'total' => $class['total'],
                    'minutes' => $class['minutes'],
                    'pass_score' => $class['pass'],
                    'critical_count' => 1,
                    'structure' => $structure,
                    'sort_order' => ++$order,
                ]);
            }
        });
    }
}
