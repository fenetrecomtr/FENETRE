<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProbeResult>
 */
class ProbeResultFactory extends Factory
{
    protected $model = ProbeResult::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'monitor_id' => InstallationMonitor::factory(),
            'checked_at' => now(),
            'outcome' => ProbeOutcome::Ok,
            'http_status' => 200,
            'latency_ms' => fake()->numberBetween(80, 600),
            'in_maintenance' => false,
            'is_retry' => false,
            'node' => 'primary',
        ];
    }

    public function slow(): static
    {
        return $this->state(['outcome' => ProbeOutcome::Slow, 'latency_ms' => 3500]);
    }

    public function failed(ProbeFailure $failure = ProbeFailure::Connect): static
    {
        return $this->state([
            'outcome' => ProbeOutcome::Fail,
            'failure_code' => $failure,
            'http_status' => null,
            'latency_ms' => null,
        ]);
    }

    public function inMaintenance(): static
    {
        return $this->state(['in_maintenance' => true]);
    }
}
