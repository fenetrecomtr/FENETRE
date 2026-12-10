<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PostTranslation> */
class PostTranslationFactory extends Factory
{
    protected $model = PostTranslation::class;

    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(4, false), '.');

        return [
            'post_id' => Post::factory(),
            'locale' => config('locales.default'),
            'title' => ucfirst($title),
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(),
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
        return $this->state(['status' => PublishStatus::Published, 'published_at' => now()->subMinute(), 'content_updated_at' => now()->subMinute()]);
    }
}
