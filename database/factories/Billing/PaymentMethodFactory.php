<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentMethodStatus;
use App\Models\Billing\PaymentMethod;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PaymentMethod> */
class PaymentMethodFactory extends Factory
{
    use CreatesCustomers;

    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        $token = 'tok_'.Str::random(24);

        return [
            'customer_id' => fn (): int => self::newCustomerId(),
            'gateway' => GatewayKey::Fake,
            'provider_method_ref' => $token,
            'provider_method_hash' => PaymentMethod::hashFor($token),
            'brand' => 'visa',
            'last4' => '4242',
            'exp_month' => 12,
            'exp_year' => (int) now()->addYears(2)->format('Y'),
            'is_default' => false,
            'status' => PaymentMethodStatus::Active,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }
}
