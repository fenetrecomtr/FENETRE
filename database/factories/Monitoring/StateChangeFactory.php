<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\StateChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StateChange>
 */
class StateChangeFactory extends Factory
{
    protected $model = StateChange::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'monitor_id' => InstallationMonitor::factory(),
            'from_state' => HealthState::Up,
            'to_state' => HealthState::Down,
            'from_health' => HealthState::Up,
            'to_health' => HealthState::Down,
            'reason' => StateReason::ConnectionFailed,
            'changed_at' => now(),
            'is_confirmed' => true,
        ];
    }
}
