<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\ScreenshotArea;
use App\Models\Cms\Screenshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Screenshot> */
class ScreenshotFactory extends Factory
{
    protected $model = Screenshot::class;

    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'area' => ScreenshotArea::General,
            'caption' => [config('locales.default') => fake()->sentence(3)],
            'alt' => [config('locales.default') => fake()->sentence(4)],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
