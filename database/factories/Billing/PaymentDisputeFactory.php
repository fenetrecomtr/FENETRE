<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\GatewayKey;
use App\Enums\Currency;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentDispute> */
class PaymentDisputeFactory extends Factory
{
    protected $model = PaymentDispute::class;

    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->succeeded(),
            'gateway' => GatewayKey::Fake,
            'provider_dispute_ref' => 'dp_'.fake()->unique()->bothify('????########'),
            'status' => DisputeStatus::NeedsResponse,
            'amount' => '120.0000',
            'currency' => Currency::TRY,
            'opened_at' => now(),
        ];
    }
}
