<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Enums\Currency;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Refund> */
class RefundFactory extends Factory
{
    protected $model = Refund::class;

    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->succeeded(),
            'order_id' => fn (array $attributes): int => Payment::query()->whereKey($attributes['payment_id'])->firstOrFail()->order_id,
            'amount' => '50.0000',
            'currency' => Currency::TRY,
            'reason' => RefundReason::CustomerRequest,
            'status' => RefundStatus::Pending,
            'revoke_entitlements' => false,
        ];
    }

    public function succeeded(): static
    {
        return $this->state(['status' => RefundStatus::Succeeded, 'processed_at' => now()]);
    }
}
