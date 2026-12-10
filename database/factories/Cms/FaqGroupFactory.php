<?php

namespace Database\Factories\Cms;

use App\Models\Cms\FaqGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FaqGroup> */
class FaqGroupFactory extends Factory
{
    protected $model = FaqGroup::class;

    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(2, false), '.');

        return [
            'key' => Str::slug($name),
            'name' => [config('locales.default') => ucfirst($name)],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
