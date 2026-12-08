<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringIncident>
 */
class MonitoringIncidentFactory extends Factory
{
    protected $model = MonitoringIncident::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'monitor_id' => InstallationMonitor::factory(),
            'type' => IncidentType::Down,
            'peak_state' => HealthState::Down,
            'status' => IncidentStatus::Open,
            'started_at' => now(),
            'root_cause' => StateReason::ConnectionFailed,
        ];
    }

    public function acknowledged(): static
    {
        return $this->state(['status' => IncidentStatus::Acknowledged, 'acknowledged_at' => now()]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IncidentStatus::Resolved,
            'resolved_at' => now(),
            'resolve_reason' => IncidentResolveReason::Recovered,
            'duration_seconds' => 600,
        ]);
    }
}
