<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<CustomerAccount>
 */
class CustomerAccountFactory extends Factory
{
    /** Testlerin kullandığı parola (proje parola kuralını sağlar). */
    public const PASSWORD = 'Parola-Ornek-2026';

    protected static ?string $hashed = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => mb_strtolower(fake()->unique()->safeEmail()),
            'password' => static::$hashed ??= Hash::make(self::PASSWORD),
            'locale' => config('locales.default'),
            'email_verified_at' => now(),
        ];
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function withoutPassword(): static
    {
        return $this->state(['password' => null, 'email_verified_at' => null]);
    }

    /** Doğrulanmış ve verilen müşteri kaydına bağlı hesap. */
    public function forCustomer(Customer $customer): static
    {
        return $this->state(['email' => mb_strtolower((string) $customer->email), 'name' => $customer->name, 'locale' => $customer->locale ?: config('locales.default')])
            ->afterCreating(fn (CustomerAccount $account) => $account->forceFill(['customer_id' => $customer->id])->save());
    }
}
