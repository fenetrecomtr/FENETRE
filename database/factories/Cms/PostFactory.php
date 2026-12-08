<?php

namespace Database\Factories\Cms;

use App\Models\Cms\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return ['is_featured' => false];
    }
}
