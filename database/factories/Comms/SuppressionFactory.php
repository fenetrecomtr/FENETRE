<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\Suppression;
use App\Services\Comms\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Suppression> */
class SuppressionFactory extends Factory
{
    protected $model = Suppression::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $address = fake()->unique()->safeEmail();

        return [
            'channel' => MessageChannel::Mail,
            'address_hash' => Address::hash(MessageChannel::Mail, $address),
            'address_encrypted' => $address,
            'reason' => SuppressionReason::BounceHard,
        ];
    }

    /** Verilen adres için bastırma kaydı. */
    public function forAddress(string $address, MessageChannel $channel = MessageChannel::Mail): static
    {
        return $this->state([
            'channel' => $channel,
            'address_hash' => Address::hash($channel, $address),
            'address_encrypted' => Address::normalize($channel, $address),
        ]);
    }

    public function reason(SuppressionReason $reason): static
    {
        return $this->state(['reason' => $reason]);
    }
}
