<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Monitoring\MaintenanceWindow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceWindow>
 */
class MaintenanceWindowFactory extends Factory
{
    protected $model = MaintenanceWindow::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'applies_to_all' => true,
            'starts_at' => now()->addDay(),
            'duration_minutes' => 60,
            'timezone' => config('app.timezone'),
            'recurrence' => MaintenanceRecurrence::None,
            'suppress_notifications' => true,
            'is_active' => true,
        ];
    }

    /** Şu anda açık olan pencere. */
    public function activeNow(): static
    {
        return $this->state(['starts_at' => now()->subMinutes(10), 'duration_minutes' => 60]);
    }

    public function recurring(MaintenanceRecurrence $recurrence): static
    {
        return $this->state(['recurrence' => $recurrence]);
    }
}
