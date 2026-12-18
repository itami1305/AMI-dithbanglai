<?php

namespace Database\Factories;

use App\Models\ExamSchool;
use App\Models\TrainingVehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingVehicle> */
class TrainingVehicleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'exam_school_id' => ExamSchool::factory(),
            'plate' => '30A-'.fake()->unique()->numerify('###.##'),
            'license_class_code' => 'B',
            'transmission' => 'manual',
        ];
    }
}
