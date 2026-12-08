<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\RollupGranularity;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\Rollup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rollup>
 */
class RollupFactory extends Factory
{
    protected $model = Rollup::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'monitor_id' => InstallationMonitor::factory(),
            'granularity' => RollupGranularity::Hour,
            'bucket_start' => now()->startOfHour(),
            'total_count' => 60,
            'ok_count' => 60,
            'slow_count' => 0,
            'failed_count' => 0,
            'maintenance_count' => 0,
            'latency_sum_ms' => 12000,
            'latency_count' => 60,
            'latency_min_ms' => 100,
            'latency_max_ms' => 400,
            'latency_p95_ms' => 350,
            'computed_at' => now(),
        ];
    }
}
