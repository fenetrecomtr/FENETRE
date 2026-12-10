<?php

namespace Database\Factories\Cms;

use App\Models\Cms\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PostCategory> */
class PostCategoryFactory extends Factory
{
    protected $model = PostCategory::class;

    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(2, false), '.');

        return [
            'key' => Str::slug($name),
            'name' => [config('locales.default') => ucfirst($name)],
            'slug' => [config('locales.default') => Str::slug($name)],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Dil başına ad ve slug.
     *
     * @param  array<string, string>  $names  Dil => ad
     */
    public function named(array $names): static
    {
        return $this->state([
            'name' => $names,
            'slug' => array_map(fn (string $name): string => Str::slug($name), $names),
        ]);
    }
}
