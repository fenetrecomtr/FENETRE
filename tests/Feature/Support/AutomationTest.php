<?php

use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketStatus;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\TicketAutomation;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $queue = SupportTestHelpers::defaultQueue();
    $this->notifications = SupportTestHelpers::recordNotifications();
    $this->agent = SupportTestHelpers::agentIn($queue);
    $this->tickets = app(TicketService::class);
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function automationTicket(): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData('Help', 'Body', 'Ada', 'ada@example.com', TicketChannel::Email));
}

it('closes resolved tickets after the configured days', function () {
    $ticket = automationTicket();
    $this->tickets->resolve($ticket);

    Carbon::setTestNow(now()->addDays(6));
    expect(app(TicketAutomation::class)->run()['closed'])->toBe(0);

    Carbon::setTestNow(now()->addDays(2));
    expect(app(TicketAutomation::class)->run()['closed'])->toBe(1)
        ->and($ticket->refresh()->status)->toBe(TicketStatus::Closed);
});

it('reminds a waiting customer once, then resolves the stale pending ticket', function () {
    $ticket = automationTicket();
    $this->tickets->reply($ticket, new MessageData('Need more info'), $this->agent, awaitCustomer: true);

    Carbon::setTestNow(now()->addDays(2));
    expect(app(TicketAutomation::class)->run()['reminded'])->toBe(0);

    Carbon::setTestNow(now()->addDays(2)); // 4. gün
    expect(app(TicketAutomation::class)->run()['reminded'])->toBe(1)
        ->and(app(TicketAutomation::class)->run()['reminded'])->toBe(0)
        ->and($this->notifications->count(SupportNotificationEvent::PendingReminder))->toBe(1);

    Carbon::setTestNow(now()->addDays(4)); // 8. gün
    expect(app(TicketAutomation::class)->run()['resolved'])->toBe(1)
        ->and($ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});
