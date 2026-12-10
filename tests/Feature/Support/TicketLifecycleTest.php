<?php

use App\Enums\Support\MessageKind;
use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Support\BlockedSender;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\Exceptions\SenderBlocked;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->notifications = SupportTestHelpers::recordNotifications();
    $this->tickets = app(TicketService::class);
    $this->agent = SupportTestHelpers::agentIn($this->queue);

    // Pazartesi 10:00 (İstanbul) = 07:00 UTC
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function openSupportTicket(array $overrides = []): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(...[
        'subject' => 'Cannot activate license',
        'body' => 'The activation fails with an error.',
        'requesterName' => 'Ada Lovelace',
        'requesterEmail' => 'Ada@Example.com',
        'channel' => TicketChannel::WebForm,
        ...$overrides,
    ]));
}

it('opens a ticket with a gap-free number, first message, SLA dates and notifications', function () {
    $ticket = openSupportTicket();

    expect($ticket->ticket_no)->toBe('TKT-2026-000001')
        ->and($ticket->public_id)->toHaveLength(26)
        ->and($ticket->status)->toBe(TicketStatus::New)
        ->and($ticket->priority)->toBe(TicketPriority::Normal)
        ->and($ticket->queue_id)->toBe($this->queue->getKey())
        ->and($ticket->requester_email)->toBe('ada@example.com')
        ->and($ticket->message_count)->toBe(1)
        ->and($ticket->messages)->toHaveCount(1)
        // 240 dk iş saati: 10:00 -> 14:00 İstanbul = 11:00 UTC
        ->and($ticket->first_response_due_at->utc()->format('H:i'))->toBe('11:00')
        // 2880 dk iş saati: Pazartesi 10:00 İstanbul'dan başlayıp hafta sonunu atlayarak sonraki Pazartesi 13:00'e varır
        ->and($ticket->resolution_due_at->copy()->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-14 13:00')
        ->and($this->notifications->has(SupportNotificationEvent::NewTicketInQueue))->toBeTrue()
        ->and($this->notifications->has(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBeTrue();

    expect(openSupportTicket(['requesterEmail' => 'b@example.com'])->ticket_no)->toBe('TKT-2026-000002');
});

it('returns the existing ticket for a repeated idempotency key', function () {
    $first = openSupportTicket(['idempotencyKey' => 'form-submit-1']);
    $second = openSupportTicket(['idempotencyKey' => 'form-submit-1']);

    expect($second->is($first))->toBeTrue()->and(Ticket::query()->count())->toBe(1);
});

it('does not send an acknowledgement for tickets recorded by an agent', function () {
    openSupportTicket(['channel' => TicketChannel::Phone]);

    expect($this->notifications->has(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBeFalse();
});

it('refuses blocked senders and files obvious spam without routing it', function () {
    BlockedSender::query()->create(['type' => 'domain', 'value' => 'spam.example']);

    expect(fn () => openSupportTicket(['requesterEmail' => 'x@Spam.example']))->toThrow(SenderBlocked::class);

    $ticket = openSupportTicket([
        'requesterEmail' => 'casino@promo.example',
        'subject' => 'CASINO BONUS',
        'body' => 'viagra casino https://a.example https://b.example https://c.example https://d.example',
    ]);

    expect($ticket->is_spam)->toBeTrue()
        ->and($ticket->assignee_id)->toBeNull()
        ->and($this->notifications->has(SupportNotificationEvent::NewTicketInQueue))->toBeFalse();
});

it('sanitizes message html on the way in', function () {
    $ticket = openSupportTicket(['bodyHtml' => '<p>Hi</p><script>alert(1)</script><img src="https://t.example/p.gif">']);
    $message = $ticket->messages->first();

    expect($message->body_html)->toContain('<p>Hi</p>')->not->toContain('script')->not->toContain('<img');
});

it('runs the agent reply flow: first response, pending pause and customer resume', function () {
    $ticket = openSupportTicket();
    $dueBefore = $ticket->resolution_due_at->copy();

    $this->tickets->reply($ticket, new MessageData('Please send a screenshot.'), $this->agent, awaitCustomer: true);
    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Pending)
        ->and($ticket->first_responded_at)->not->toBeNull()
        ->and($ticket->sla_paused_at)->not->toBeNull()
        ->and($ticket->message_count)->toBe(2)
        ->and($this->notifications->has(SupportNotificationEvent::AgentReplied))->toBeTrue();

    // Müşteri iş saati içinde 60 dk sonra yanıtlar: çözüm vadesi 60 iş dakikası uzar.
    Carbon::setTestNow('2026-12-07 08:00:00');
    $this->tickets->receiveCustomerMessage($ticket, new MessageData('Here it is.'));
    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->sla_paused_at)->toBeNull()
        ->and((int) $dueBefore->diffInMinutes($ticket->resolution_due_at, false))->toBeGreaterThanOrEqual(60)
        ->and($ticket->messages)->toHaveCount(3)
        ->and($this->notifications->has(SupportNotificationEvent::CustomerReplied))->toBeTrue();
});

it('keeps internal notes out of the customer thread and the SLA', function () {
    $ticket = openSupportTicket();

    $this->tickets->addNote($ticket, 'Looks like a duplicate.', $this->agent);
    $ticket->refresh();

    expect($ticket->first_responded_at)->toBeNull()
        ->and($ticket->publicMessages)->toHaveCount(1)
        ->and($ticket->messages)->toHaveCount(2);
});

it('walks resolved -> reopen -> resolved -> closed and rejects invalid transitions', function () {
    $ticket = openSupportTicket();

    $this->tickets->resolve($ticket, $this->agent);
    expect($ticket->status)->toBe(TicketStatus::Resolved)->and($ticket->resolved_at)->not->toBeNull();

    $this->tickets->reopen($ticket, $this->agent);
    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->reopened_count)->toBe(1)
        ->and($ticket->resolved_at)->toBeNull();

    $this->tickets->resolve($ticket, $this->agent);
    $this->tickets->close($ticket, $this->agent);
    expect($ticket->status)->toBe(TicketStatus::Closed)->and($ticket->closed_at)->not->toBeNull();

    expect(fn () => $this->tickets->changeStatus($ticket, TicketStatus::Open))->toThrow(InvalidTicketTransition::class);
    expect(fn () => $this->tickets->reply($ticket, new MessageData('late'), $this->agent))->toThrow(TicketOperationRejected::class);
    expect(fn () => $this->tickets->changeStatus(openSupportTicket(['requesterEmail' => 'c@example.com']), TicketStatus::Merged))->toThrow(TicketOperationRejected::class);
});

it('reopens a resolved ticket on a customer reply inside the window and opens a follow-up outside it', function () {
    $ticket = openSupportTicket();
    $this->tickets->resolve($ticket, $this->agent);

    $this->tickets->receiveCustomerMessage($ticket, new MessageData('Still broken.'));
    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);

    $this->tickets->resolve($ticket, $this->agent);
    Carbon::setTestNow(now()->addDays(15));

    $message = $this->tickets->receiveCustomerMessage($ticket, new MessageData('It happened again.'));
    $followUp = $message->ticket;

    expect($followUp->is($ticket))->toBeFalse()
        ->and($followUp->follow_up_of_id)->toBe($ticket->getKey())
        ->and($followUp->status)->toBeIn([TicketStatus::New, TicketStatus::Open]);
});

it('opens a follow-up ticket when the customer replies to a closed ticket', function () {
    $ticket = openSupportTicket();
    $this->tickets->resolve($ticket, $this->agent);
    $this->tickets->close($ticket, $this->agent);

    $followUp = $this->tickets->receiveCustomerMessage($ticket, new MessageData('One more question.'))->ticket;

    expect($followUp->follow_up_of_id)->toBe($ticket->getKey())->and($ticket->refresh()->status)->toBe(TicketStatus::Closed);
});

it('recalculates SLA dates when the priority changes', function () {
    $ticket = openSupportTicket();
    $normalDue = $ticket->first_response_due_at->copy();

    $this->tickets->changePriority($ticket, TicketPriority::Urgent, $this->agent);

    // 60 dk hedef: 10:00 + 60 = 11:00 İstanbul (08:00 UTC)
    expect($ticket->first_response_due_at->utc()->format('H:i'))->toBe('08:00')
        ->and($ticket->first_response_due_at->lt($normalDue))->toBeTrue()
        ->and($ticket->version)->toBeGreaterThan(1);
});

it('assigns only eligible queue members and moves new tickets to open', function () {
    $ticket = openSupportTicket();
    $outsider = SupportTestHelpers::agentIn(SupportQueue::factory()->create());
    $unavailable = SupportTestHelpers::agentIn($this->queue, available: false);

    expect(fn () => $this->tickets->assign($ticket, $outsider))->toThrow(TicketOperationRejected::class)
        ->and(fn () => $this->tickets->assign($ticket, $unavailable))->toThrow(TicketOperationRejected::class);

    $this->tickets->assign($ticket, $this->agent, actor: null);

    expect($ticket->assignee_id)->toBe($this->agent->getKey())
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($this->notifications->has(SupportNotificationEvent::TicketAssigned))->toBeTrue();

    $this->tickets->assign($ticket, null);
    expect($ticket->assignee_id)->toBeNull();
});

it('only soft deletes spam or closed tickets and never alters or deletes messages', function () {
    $ticket = openSupportTicket();

    expect(fn () => $this->tickets->softDelete($ticket))->toThrow(TicketOperationRejected::class);

    $this->tickets->markSpam($ticket, $this->agent);
    $this->tickets->softDelete($ticket, $this->agent);
    expect($ticket->trashed())->toBeTrue();

    $this->tickets->restore($ticket, $this->agent);
    expect($ticket->trashed())->toBeFalse();

    $message = $ticket->messages->first();
    $message->kind = MessageKind::Note;

    expect(fn () => $message->save())->toThrow(LogicException::class)
        ->and(fn () => $message->delete())->toThrow(LogicException::class);

    expect(SupportMessage::query()->count())->toBe(1);
});

it('syncs tags in lowercase and manages followers', function () {
    $ticket = openSupportTicket();

    $this->tickets->syncTags($ticket, ['Billing', ' billing ', 'VIP']);
    $this->tickets->addFollowerUser($ticket, $this->agent);
    $this->tickets->addFollowerEmail($ticket, 'CC@Example.com');
    $this->tickets->addFollowerEmail($ticket, 'cc@example.com');

    expect($ticket->tags()->pluck('name')->sort()->values()->all())->toBe(['billing', 'vip'])
        ->and($ticket->followers()->count())->toBe(2);
});
