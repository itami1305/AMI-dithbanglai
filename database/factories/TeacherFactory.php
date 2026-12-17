<?php

namespace Database\Factories;

use App\Enums\TeacherStatus;
use App\Models\ExamSchool;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Teacher> */
class TeacherFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'exam_school_id' => ExamSchool::factory(),
            'name' => fake()->name(),
            'phone' => '09'.fake()->unique()->numerify('########'),
            'license_classes' => ['B'],
            'vehicle_plate' => '30A-567.89',
            'vehicle_type' => 'Số sàn',
            'training_ground' => 'Bãi tập Sa hình số 1',
            'status' => TeacherStatus::Approved,
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => TeacherStatus::Pending, 'approved_at' => null]);
    }
}
