<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\ExamSchool;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSchool>
 */
class ExamSchoolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('??###')),
            'name' => 'Trường lái xe '.fake()->city(),
            'type' => SchoolType::Training,
            'status' => SchoolStatus::Active,
            'province_code' => '11',
            'province' => 'Hà Nội',
            'address_detail' => fake()->streetAddress(),
            'phone' => '09'.fake()->numerify('########'),
        ];
    }

    /**
     * A training licence valid for another year.
     */
    public function licensed(): static
    {
        return $this->state(fn (): array => [
            'training_license_no' => 'GP-'.fake()->numerify('####'),
            'training_license_issuer' => 'Sở Xây dựng Hà Nội',
            'training_license_issued_at' => today()->subYear(),
            'training_license_expires_at' => today()->addYear(),
            'training_capacity' => 500,
        ]);
    }

    /**
     * A valid exam centre certificate (and the type to match).
     */
    public function examCenter(): static
    {
        return $this->state(fn (): array => [
            'type' => SchoolType::ExamCenter,
            'exam_center_cert_no' => 'SH-'.fake()->numerify('####'),
            'exam_center_grade' => 2,
            'exam_center_cert_expires_at' => today()->addYear(),
        ]);
    }
}
