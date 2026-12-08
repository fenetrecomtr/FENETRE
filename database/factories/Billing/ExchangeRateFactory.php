<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\ExchangeRateSource;
use App\Models\Billing\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExchangeRate> */
class ExchangeRateFactory extends Factory
{
    protected $model = ExchangeRate::class;

    public function definition(): array
    {
        return [
            'base_currency' => 'USD',
            'quote_currency' => 'TRY',
            'rate' => '40.00000000',
            'rate_date' => now()->toDateString(),
            'source' => ExchangeRateSource::Manual,
        ];
    }

    public function pair(string $base, string $quote, string $rate): static
    {
        return $this->state(['base_currency' => $base, 'quote_currency' => $quote, 'rate' => $rate]);
    }
}
