<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentEventStatus;
use App\Models\Billing\PaymentEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentEvent> */
class PaymentEventFactory extends Factory
{
    protected $model = PaymentEvent::class;

    public function definition(): array
    {
        return [
            'gateway' => GatewayKey::Fake,
            'provider_event_id' => 'evt_'.fake()->unique()->bothify('????########'),
            'event_type' => 'payment.succeeded',
            'status' => PaymentEventStatus::Received,
            'payload_hash' => hash('sha256', fake()->uuid()),
            'payload' => ['sample' => true],
            'received_at' => now(),
        ];
    }
}
