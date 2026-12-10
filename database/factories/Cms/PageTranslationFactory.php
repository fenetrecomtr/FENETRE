<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PageTranslation> */
class PageTranslationFactory extends Factory
{
    protected $model = PageTranslation::class;

    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(3, false), '.');

        return [
            'page_id' => Page::factory(),
            'locale' => config('locales.default'),
            'title' => ucfirst($title),
            'slug' => Str::slug($title),
            'summary' => fake()->sentence(),
            'blocks' => [],
            'status' => PublishStatus::Draft,
        ];
    }

    public function locale(string $locale): static
    {
        return $this->state(['locale' => $locale]);
    }

    /** Yayımda: yayın anı geçmişte. */
    public function published(): static
    {
        return $this->state(['status' => PublishStatus::Published, 'published_at' => now()->subMinute(), 'content_updated_at' => now()->subMinute()]);
    }

    public function scheduledFor(CarbonInterface $at): static
    {
        return $this->state(['status' => PublishStatus::Scheduled, 'scheduled_at' => $at]);
    }

    public function archived(): static
    {
        return $this->state(['status' => PublishStatus::Archived]);
    }
}
