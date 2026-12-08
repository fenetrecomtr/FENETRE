<?php

namespace Database\Factories\Cms;

use App\Models\Cms\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tag> */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'name' => [config('locales.default') => $name],
            'slug' => [config('locales.default') => Str::slug($name)],
        ];
    }
}
