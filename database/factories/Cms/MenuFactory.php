<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\MenuKey;
use App\Models\Cms\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Menu> */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    public function definition(): array
    {
        return ['key' => MenuKey::Header, 'name' => 'Header'];
    }
}
