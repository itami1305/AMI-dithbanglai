<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '09'.fake()->numerify('########'),
            'interest' => 'Hạng B - Ô tô số tự động (B1 cũ)',
            'source' => fake()->randomElement(['contact', 'modal', 'register']),
            'status' => LeadStatus::New,
        ];
    }

    public function status(LeadStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
