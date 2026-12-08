<?php

namespace Database\Factories\Cms;

use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeatureRow> */
class FeatureRowFactory extends Factory
{
    protected $model = FeatureRow::class;

    public function definition(): array
    {
        return [
            'group_id' => FeatureGroup::factory(),
            'label' => [config('locales.default') => ucfirst(fake()->unique()->words(3, true))],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
