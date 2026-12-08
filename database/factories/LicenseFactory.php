<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Enums\Licensing\LicenseStatus;
use App\Models\Customer;
use App\Models\License;
use App\Models\Plan;
use App\Services\Licensing\LicenseKeyGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<License>
 */
class LicenseFactory extends Factory
{
    protected $model = License::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $keys = new LicenseKeyGenerator;
        $key = $keys->generate();

        return [
            'customer_id' => fn () => Customer::query()->create([
                'type' => CustomerType::Organization,
                'name' => fake()->company(),
                'locale' => 'en',
            ])->getKey(),
            'plan_id' => fn () => Plan::query()->create([
                'code' => 'plan-'.Str::lower(Str::random(8)),
                'name' => ['en' => fake()->word()],
            ])->getKey(),
            'key' => $key,
            'key_hash' => $keys->hash($key),
            'key_hint' => $keys->hint($key),
            'status' => LicenseStatus::Active,
            'issued_at' => now(),
            'expires_at' => null,
            'max_activations' => 1,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => LicenseStatus::Suspended, 'status_reason' => 'test', 'status_changed_at' => now()]);
    }

    public function revoked(): static
    {
        return $this->state(['status' => LicenseStatus::Revoked, 'status_reason' => 'test', 'status_changed_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function expiringAt(\DateTimeInterface $date): static
    {
        return $this->state(['expires_at' => $date]);
    }
}
