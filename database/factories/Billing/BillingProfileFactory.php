<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Models\Billing\BillingProfile;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BillingProfile> */
class BillingProfileFactory extends Factory
{
    use CreatesCustomers;

    protected $model = BillingProfile::class;

    public function definition(): array
    {
        return [
            'customer_id' => fn (): int => self::newCustomerId(),
            'billing_name' => fake()->company(),
            'tax_id_type' => TaxIdType::None,
            'tax_id_status' => TaxIdStatus::Unchecked,
            'country_code' => 'TR',
            'city' => fake()->city(),
            'address' => fake()->streetAddress(),
            'invoice_email' => fake()->safeEmail(),
            'locale' => config('locales.default'),
        ];
    }

    /** Yurt içi işletme (geçerli VKN). */
    public function domesticBusiness(): static
    {
        return $this->state(['tax_id_type' => TaxIdType::TrVkn, 'tax_id' => '1234567890', 'tax_id_status' => TaxIdStatus::Valid, 'country_code' => 'TR']);
    }

    /** Doğrulanmış AB KDV numaralı işletme. */
    public function euBusiness(string $country = 'DE', string $taxId = 'DE123456789'): static
    {
        return $this->state(['tax_id_type' => TaxIdType::EuVat, 'tax_id' => $taxId, 'tax_id_status' => TaxIdStatus::Valid, 'country_code' => $country]);
    }

    /** Vergi numarasız bireysel müşteri. */
    public function individual(string $country = 'TR'): static
    {
        return $this->state(['tax_id_type' => TaxIdType::None, 'tax_id' => null, 'country_code' => $country]);
    }
}
