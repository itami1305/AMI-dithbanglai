<?php

namespace Database\Factories;

use App\Enums\TrainingRuleStatus;
use App\Models\TrainingRuleSet;
use App\Services\App\TrainingRules;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingRuleSet> */
class TrainingRuleSetFactory extends Factory
{
    /** Bản nháp chép từ bộ đang hiệu lực, có hiệu lực từ tháng sau. */
    public function definition(): array
    {
        $current = app(TrainingRules::class)->current();

        return [
            'name' => 'Quy định thử nghiệm',
            'document_no' => 'Thông tư '.fake()->unique()->numberBetween(1, 99).'/2027/TT-BXD',
            'effective_from' => today()->addMonth(),
            'metrics' => $current->metrics,
            'targets' => $current->targets,
            'limits' => $current->limits,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => TrainingRuleStatus::Published, 'published_at' => now()]);
    }
}
