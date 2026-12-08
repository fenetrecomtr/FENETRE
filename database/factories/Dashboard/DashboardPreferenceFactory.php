<?php

namespace Database\Factories\Dashboard;

use App\Models\Dashboard\DashboardPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardPreference>
 */
class DashboardPreferenceFactory extends Factory
{
    protected $model = DashboardPreference::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'layout' => ['order' => [], 'hidden' => [], 'spans' => []],
            'default_range' => 'last_30_days',
            'default_currency' => null,
        ];
    }
}
