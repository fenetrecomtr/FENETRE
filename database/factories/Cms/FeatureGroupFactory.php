<?php

namespace Database\Factories\Cms;

use App\Models\Cms\FeatureGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeatureGroup> */
class FeatureGroupFactory extends Factory
{
    protected $model = FeatureGroup::class;

    public function definition(): array
    {
        return ['name' => [config('locales.default') => ucfirst(rtrim(fake()->unique()->sentence(2, false), '.'))], 'sort_order' => 0, 'is_active' => true];
    }
}
