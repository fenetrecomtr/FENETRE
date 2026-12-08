<?php

namespace Database\Factories;

use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\License;
use App\Models\LicenseModuleRequest;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LicenseModuleRequest>
 */
class LicenseModuleRequestFactory extends Factory
{
    protected $model = LicenseModuleRequest::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'license_id' => License::factory(),
            'module_id' => fn () => Module::query()->create([
                'key' => 'm_'.Str::lower(Str::random(8)),
                'name' => ['en' => fake()->word()],
            ])->getKey(),
            'status' => ModuleRequestStatus::Open,
            'request_count' => 1,
            'first_requested_at' => now(),
            'last_requested_at' => now(),
        ];
    }
}
