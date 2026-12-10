<?php

namespace Database\Factories\Billing\Concerns;

use App\Enums\CustomerType;
use App\Models\Customer;

/** Faturalama fabrikalarının bağlı müşteriyi (fabrikası olmayan çekirdek kayıt) üretmesi için ortak yardımcı. */
trait CreatesCustomers
{
    /** Geçerli, benzersiz bir müşteri kaydı oluşturur ve kimliğini döndürür. */
    protected static function newCustomerId(string $country = 'TR', ?string $taxNumber = null): int
    {
        return Customer::query()->create([
            'type' => CustomerType::Organization,
            'name' => fake()->unique()->company(),
            'email' => fake()->unique()->safeEmail(),
            'country_code' => $country,
            'tax_number' => $taxNumber,
            'locale' => config('locales.default'),
        ])->id;
    }
}
