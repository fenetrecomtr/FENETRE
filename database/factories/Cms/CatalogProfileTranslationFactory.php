<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<CatalogProfileTranslation> */
class CatalogProfileTranslationFactory extends Factory
{
    protected $model = CatalogProfileTranslation::class;

    public function definition(): array
    {
        $headline = rtrim(fake()->unique()->sentence(3, false), '.');

        return [
            'profile_id' => CatalogProfile::factory(),
            'locale' => config('locales.default'),
            'slug' => Str::slug($headline),
            'headline' => ucfirst($headline),
            'blocks' => [],
            'status' => PublishStatus::Draft,
        ];
    }

    public function locale(string $locale): static
    {
        return $this->state(['locale' => $locale]);
    }

    public function published(): static
    {
        return $this->state(['status' => PublishStatus::Published, 'published_at' => now()->subMinute()]);
    }
}
