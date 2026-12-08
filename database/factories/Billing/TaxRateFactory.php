<?php

namespace Database\Factories\Billing;

use App\Models\Billing\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TaxRate> */
class TaxRateFactory extends Factory
{
    protected $model = TaxRate::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('rate_????????'),
            'country_code' => 'TR',
            'name' => ['tr' => 'KDV', 'en' => 'VAT'],
            'rate' => '20.0000',
            'valid_from' => '2023-07-10',
            'valid_to' => null,
            'is_default' => true,
        ];
    }

    public function country(string $country, string $rate): static
    {
        return $this->state(['country_code' => $country, 'rate' => $rate]);
    }
}
