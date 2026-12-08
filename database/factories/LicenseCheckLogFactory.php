<?php

namespace Database\Factories;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LicenseCheckLog>
 */
class LicenseCheckLogFactory extends Factory
{
    protected $model = LicenseCheckLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'endpoint' => LicenseEndpoint::Check,
            'outcome' => CheckOutcome::Active,
            'http_status' => 200,
            'ip' => fake()->ipv4(),
            'request_id' => (string) Str::ulid(),
            'duration_ms' => fake()->numberBetween(2, 40),
        ];
    }
}
