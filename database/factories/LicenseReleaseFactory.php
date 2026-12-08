<?php

namespace Database\Factories;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LicenseRelease>
 */
class LicenseReleaseFactory extends Factory
{
    protected $model = LicenseRelease::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numerify('#.##.#'),
            'status' => ReleaseStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => ReleaseStatus::Published, 'published_at' => now()]);
    }
}
