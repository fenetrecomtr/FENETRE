<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageEventType;
use App\Models\Comms\MessageEvent;
use App\Models\Comms\OutboundMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MessageEvent> */
class MessageEventFactory extends Factory
{
    protected $model = MessageEvent::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'message_id' => OutboundMessage::factory(),
            'type' => MessageEventType::Queued,
            'occurred_at' => now(),
        ];
    }
}
