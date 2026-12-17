<?php

namespace Database\Factories;

use App\Models\ExamSchool;
use App\Models\TrainingCourse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingCourse> */
class TrainingCourseFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'exam_school_id' => ExamSchool::factory(),
            'license_class_code' => 'B',
            'program' => 'B-MT',
            'name' => 'Khóa hạng B',
            'code' => '01003K'.today()->addWeek()->format('y').fake()->unique()->numberBetween(1000, 9999),
            'starts_on' => today()->addWeek(),
            'ends_on' => today()->addWeek()->addDays(80),
            'class_theory_students' => 20,
            'remote_theory_students' => 10,
        ];
    }
}
