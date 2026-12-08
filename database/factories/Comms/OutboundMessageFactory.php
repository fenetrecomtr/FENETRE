<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Address;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<OutboundMessage> */
class OutboundMessageFactory extends Factory
{
    protected $model = OutboundMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $address = fake()->unique()->safeEmail();

        return [
            'channel' => MessageChannel::Mail,
            'event' => 'license.expiring',
            'locale' => 'tr',
            'category' => NotificationCategory::Account,
            'severity' => NotificationSeverity::Notice,
            'recipient_type' => 'raw',
            'recipient_encrypted' => $address,
            'recipient_hash' => Address::hash(MessageChannel::Mail, $address),
            'subject' => fake()->sentence(4),
            'body_html' => '<p>'.fake()->sentence().'</p>',
            'body_text' => fake()->sentence(),
            'status' => MessageStatus::Queued,
            'idempotency_key' => (string) Str::ulid(),
        ];
    }

    public function status(MessageStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function sms(): static
    {
        return $this->state(fn () => [
            'channel' => MessageChannel::Sms,
            'subject' => null,
            'body_html' => null,
            'recipient_encrypted' => '+905001112233',
            'recipient_hash' => Address::hash(MessageChannel::Sms, '+905001112233'),
        ]);
    }
}
