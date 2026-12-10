<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Currency;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'customer_id' => fn (array $attributes): int => Order::query()->whereKey($attributes['order_id'])->firstOrFail()->customer_id,
            'kind' => PaymentKind::Checkout,
            'gateway' => GatewayKey::Fake,
            'amount' => '120.0000',
            'currency' => Currency::TRY,
            'status' => PaymentStatus::Created,
        ];
    }

    public function succeeded(): static
    {
        return $this->state(['status' => PaymentStatus::Succeeded, 'paid_at' => now()]);
    }
}
