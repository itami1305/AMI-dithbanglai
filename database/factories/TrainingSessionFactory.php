<?php

namespace Database\Factories;

use App\Enums\TrainingType;
use App\Models\Teacher;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingSession> */
class TrainingSessionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = today()->addDays(2)->setTime(8, 0);

        return [
            'teacher_id' => Teacher::factory(),
            'type' => TrainingType::Yard,
            'content' => 'Bài 1 - 5',
            'location' => 'Bãi tập Sa hình số 1',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(2),
            'capacity' => 1,
            'cancel_hours' => 12,
        ];
    }
}
