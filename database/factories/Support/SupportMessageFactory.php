<?php

namespace Database\Factories\Support;

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SupportMessage> */
class SupportMessageFactory extends Factory
{
    protected $model = SupportMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'kind' => MessageKind::Reply,
            'direction' => MessageDirection::Inbound,
            'author_type' => MessageAuthorType::Requester,
            'author_name' => fake()->name(),
            'author_email' => fake()->safeEmail(),
            'channel' => TicketChannel::WebForm,
            'body_text' => fake()->paragraph(),
        ];
    }
}
