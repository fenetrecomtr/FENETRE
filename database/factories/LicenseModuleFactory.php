<?php

namespace Database\Factories;

use App\Enums\Licensing\ModuleGrantEffect;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LicenseModule>
 */
class LicenseModuleFactory extends Factory
{
    protected $model = LicenseModule::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'license_id' => License::factory(),
            'module_id' => fn () => Module::query()->create([
                'key' => 'm_'.Str::lower(Str::random(8)),
                'name' => ['en' => fake()->word()],
            ])->getKey(),
            'effect' => ModuleGrantEffect::Grant,
        ];
    }

    public function deny(): static
    {
        return $this->state(['effect' => ModuleGrantEffect::Deny]);
    }
}
