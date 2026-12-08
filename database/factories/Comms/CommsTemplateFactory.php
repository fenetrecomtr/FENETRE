<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\CommsTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CommsTemplate> */
class CommsTemplateFactory extends Factory
{
    protected $model = CommsTemplate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'event' => NotificationEvent::LicenseExpiring,
            'channel' => MessageChannel::Mail,
            'subject' => ['tr' => 'Konu', 'en' => 'Subject'],
            'body' => ['tr' => 'Merhaba {{ recipient.name }}.', 'en' => 'Hello {{ recipient.name }}.'],
            'is_active' => true,
            'is_system' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
