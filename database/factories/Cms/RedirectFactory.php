<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\RedirectStatus;
use App\Models\Cms\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Redirect> */
class RedirectFactory extends Factory
{
    protected $model = Redirect::class;

    public function definition(): array
    {
        return [
            'locale_scope' => '*',
            'from_path' => 'old/'.fake()->unique()->slug(2),
            'to_url' => '/'.config('locales.default'),
            'status_code' => RedirectStatus::MovedPermanently,
            'is_active' => true,
        ];
    }
}
