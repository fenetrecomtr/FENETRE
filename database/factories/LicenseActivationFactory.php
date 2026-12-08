<?php

namespace Database\Factories;

use App\Enums\Licensing\ActivationStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LicenseActivation>
 */
class LicenseActivationFactory extends Factory
{
    protected $model = LicenseActivation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'license_id' => License::factory(),
            'domain' => fake()->unique()->domainName(),
            'status' => ActivationStatus::Active,
            'first_activated_at' => now(),
            'last_activated_at' => now(),
            'last_seen_at' => now(),
            'last_ip' => fake()->ipv4(),
            'activation_count' => 1,
        ];
    }

    public function released(): static
    {
        return $this->state(['status' => ActivationStatus::Released, 'released_at' => now(), 'release_reason' => 'test']);
    }
}
