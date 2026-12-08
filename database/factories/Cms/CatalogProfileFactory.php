<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CatalogProfile> */
class CatalogProfileFactory extends Factory
{
    protected $model = CatalogProfile::class;

    public function definition(): array
    {
        return [
            'profilable_type' => CatalogSubject::Plan,
            'profilable_id' => fn (): int => Plan::query()->create([
                'code' => fake()->unique()->slug(2),
                'name' => [config('locales.default') => fake()->words(2, true)],
            ])->getKey(),
        ];
    }
}
