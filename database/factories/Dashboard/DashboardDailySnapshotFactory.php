<?php

namespace Database\Factories\Dashboard;

use App\Models\Dashboard\DashboardDailySnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardDailySnapshot>
 */
class DashboardDailySnapshotFactory extends Factory
{
    protected $model = DashboardDailySnapshot::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'snapshot_date' => now()->toDateString(),
            'metric_key' => 'customers_total',
            'currency' => DashboardDailySnapshot::NO_CURRENCY,
            'amount' => null,
            'count' => fake()->numberBetween(0, 500),
            'captured_at' => now(),
        ];
    }
}
