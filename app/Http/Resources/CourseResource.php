<?php

namespace App\Http\Resources;

use App\Models\Course;
use App\Models\CoursePackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    private bool $detail = false;

    public function withDetail(): static
    {
        $this->detail = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $priceFrom = $this->packages->min('amount');

        $data = [
            'slug' => $this->slug,
            'code' => $this->code,
            'name' => $this->name,
            'title' => $this->title,
            'kicker' => $this->kicker,
            'icon' => $this->icon,
            'featured' => $this->featured,
            'button_label' => $this->button_label,
            'features' => $this->features,
            'price_from' => $priceFrom === null ? null : ['amount' => $priceFrom, 'currency' => 'VND'],
        ];

        if (! $this->detail) {
            return $data;
        }

        return $data + [
            'description' => $this->description,
            'seo_description' => $this->seo_description,
            'price_note' => $this->price_note,
            'packages' => $this->packages->map(fn (CoursePackage $package) => [
                'code' => $package->code,
                'name' => $package->name,
                'description' => $package->description,
                'featured' => $package->featured,
                'theme' => $package->theme,
                'price' => [
                    'amount' => $package->amount,
                    'original_amount' => $package->original_amount,
                    'currency' => 'VND',
                    'unit' => $package->unit,
                ],
                'benefit_groups' => $package->benefit_groups,
            ])->all(),
        ];
    }
}
