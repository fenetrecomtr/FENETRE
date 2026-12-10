<?php

namespace Database\Factories\Support;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Doğrudan talep satırı üretir (servisi çalıştırmaz: SLA, atama ve ileti yoktur).
 * Yaşam döngüsü davranışı sınanacaksa `TicketService::open()` kullanılmalıdır.
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        static $sequence = 0;
        $sequence++;

        return [
            'ticket_no' => sprintf('TKT-%d-%06d', now()->year, 900000 + $sequence),
            'subject' => fake()->sentence(5),
            'type' => TicketType::Question,
            'status' => TicketStatus::New,
            'priority' => TicketPriority::Normal,
            'channel' => TicketChannel::WebForm,
            'queue_id' => SupportQueue::factory(),
            'requester_name' => fake()->name(),
            'requester_email' => fake()->unique()->safeEmail(),
            'sender_verified' => true,
            'last_activity_at' => now(),
            'message_count' => 0,
            'version' => 1,
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function spam(): static
    {
        return $this->state(['is_spam' => true, 'spam_score' => 90]);
    }
}
