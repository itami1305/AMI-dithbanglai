<?php

namespace App\Services;

use App\Models\LicenseClass;
use Illuminate\Support\Facades\Schema;

class QuizClasses
{
    public function all(): array
    {
        if (! Schema::hasTable('license_classes')) {
            return config('quiz.classes');
        }

        return LicenseClass::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (LicenseClass $class) => [$class->code => [
                'name' => $class->name,
                'desc' => $class->description,
                'bank' => $class->question_set_code,
                'dl_key' => 'critical',
                'total' => $class->total,
                'minutes' => $class->minutes,
                'pass' => $class->pass_score,
                'critical_count' => $class->critical_count,
                'structure' => $class->structure,
            ]])->all();
    }
}
