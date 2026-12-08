<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentUpdate>
 */
class IncidentUpdateFactory extends Factory
{
    protected $model = IncidentUpdate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'incident_id' => MonitoringIncident::factory(),
            'kind' => IncidentUpdateKind::Note,
            'body' => [config('locales.default') => fake()->sentence()],
            'is_public' => false,
            'created_at' => now(),
        ];
    }
}
