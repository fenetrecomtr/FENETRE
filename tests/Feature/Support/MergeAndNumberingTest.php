<?php

use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\TicketMergeService;
use App\Services\Support\TicketNumberGenerator;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    $this->tickets = app(TicketService::class);
    $this->merge = app(TicketMergeService::class);
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function mergeTicket(string $email = 'ada@example.com', string $subject = 'Question'): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(
        subject: $subject,
        body: 'First message of '.$subject,
        requesterName: 'Ada',
        requesterEmail: $email,
        channel: TicketChannel::Email,
    ));
}

it('numbers tickets without gaps and restarts every year', function () {
    $generator = app(TicketNumberGenerator::class);

    expect($generator->next())->toBe('TKT-2026-000001')
        ->and($generator->next())->toBe('TKT-2026-000002');

    Carbon::setTestNow('2027-01-04 10:00:00');
    expect($generator->next())->toBe('TKT-2027-000001');
});

it('does not burn a number when the surrounding transaction rolls back', function () {
    $generator = app(TicketNumberGenerator::class);

    try {
        DB::transaction(function () use ($generator): void {
            $generator->next();

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    expect($generator->next())->toBe('TKT-2026-000001');
});

it('uses the configured prefix', function () {
    config(['support.ticket_prefix' => 'HLP']);

    expect(app(TicketNumberGenerator::class)->next())->toBe('HLP-2026-000001');
});

it('merges a ticket: messages move, source closes into merged, SLA keeps the earliest due date', function () {
    $target = mergeTicket(subject: 'Target');
    Carbon::setTestNow('2026-12-07 08:00:00');
    $source = mergeTicket(subject: 'Duplicate');
    $this->tickets->syncTags($source, ['urgent']);
    $this->tickets->addFollowerUser($source, $this->agent);
    $earliestDue = $target->first_response_due_at->copy();

    $merged = $this->merge->merge($source, $target, $this->agent);
    $source->refresh();
    $target->refresh();

    expect($merged->is($target))->toBeTrue()
        ->and($source->status)->toBe(TicketStatus::Merged)
        ->and($source->merged_into_id)->toBe($target->getKey())
        ->and($source->first_response_due_at)->toBeNull()
        ->and($source->messages)->toHaveCount(0)
        ->and($target->messages)->toHaveCount(3)
        ->and($target->message_count)->toBe(3)
        ->and($target->first_response_due_at->equalTo($earliestDue))->toBeTrue()
        ->and($target->tags()->pluck('name')->all())->toBe(['urgent'])
        ->and($target->followers()->count())->toBe(1)
        ->and(SupportMessage::query()->where('original_ticket_id', $source->getKey())->count())->toBe(1)
        ->and($target->messages->where('kind', MessageKind::System))->toHaveCount(1);
});

it('refuses invalid merges', function () {
    $a = mergeTicket('a@example.com');
    $b = mergeTicket('b@example.com');

    expect(fn () => $this->merge->merge($a, $a, $this->agent))->toThrow(TicketOperationRejected::class)
        ->and(fn () => $this->merge->merge($a, $b, $this->agent))->toThrow(TicketOperationRejected::class);

    $closed = mergeTicket('a@example.com');
    $this->tickets->resolve($closed);
    $this->tickets->close($closed);

    expect(fn () => $this->merge->merge($a, $closed, $this->agent))->toThrow(TicketOperationRejected::class);

    $resolved = mergeTicket('a@example.com');
    $this->tickets->resolve($resolved);
    expect(fn () => $this->merge->merge($resolved, $a, $this->agent))->toThrow(InvalidTicketTransition::class);

    $this->merge->merge($a, $b, $this->agent, confirmDifferentRequester: true);
    expect($a->refresh()->status)->toBe(TicketStatus::Merged);
});

it('routes a customer reply on a merged ticket to the merge target', function () {
    $target = mergeTicket(subject: 'Target');
    $source = mergeTicket(subject: 'Duplicate');
    $this->merge->merge($source, $target, $this->agent);

    $message = $this->tickets->receiveCustomerMessage($source->refresh(), new MessageData('More info'));

    expect($message->ticket_id)->toBe($target->getKey());
});

it('splits a later customer message into a new ticket without notifying the customer', function () {
    $ticket = mergeTicket();
    $second = $this->tickets->receiveCustomerMessage($ticket, new MessageData('Different topic'));

    $new = $this->merge->split($ticket, $second, $this->agent);

    expect($new->split_from_id)->toBe($ticket->getKey())
        ->and($new->messages)->toHaveCount(1)
        ->and($new->messages->first()->original_ticket_id)->toBe($ticket->getKey())
        ->and($new->queue_id)->toBe($ticket->queue_id)
        ->and($ticket->refresh()->messages)->toHaveCount(1);
});

it('carries the sender verification state of the source over to a split ticket', function () {
    $ticket = mergeTicket();
    $ticket->forceFill(['sender_verified' => false])->save();
    $second = $this->tickets->receiveCustomerMessage($ticket, new MessageData('Different topic'));

    expect($this->merge->split($ticket, $second, $this->agent)->refresh()->sender_verified)->toBeFalse();
});

it('refuses to split the first or a foreign message', function () {
    $ticket = mergeTicket();
    $other = mergeTicket('b@example.com');

    expect(fn () => $this->merge->split($ticket, $ticket->messages->first(), $this->agent))->toThrow(TicketOperationRejected::class)
        ->and(fn () => $this->merge->split($ticket, $other->messages->first(), $this->agent))->toThrow(TicketOperationRejected::class);
});
