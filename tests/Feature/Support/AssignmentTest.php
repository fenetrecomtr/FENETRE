<?php

use App\Enums\Support\AssignmentStrategy;
use App\Enums\Support\RuleEvent;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Support\AssignmentRule;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\AssignmentEngine;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\InvalidRuleDefinition;
use App\Services\Support\TicketService;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->notifications = SupportTestHelpers::recordNotifications();
});

function openFor(string $email = 'a@example.com', array $overrides = []): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(...[
        'subject' => 'Help',
        'body' => 'Body text',
        'requesterName' => 'Ada',
        'requesterEmail' => $email,
        'channel' => TicketChannel::Email,
        ...$overrides,
    ]));
}

it('leaves tickets unassigned in a manual queue', function () {
    $queue = SupportTestHelpers::defaultQueue(strategy: AssignmentStrategy::Manual);
    SupportTestHelpers::agentIn($queue);

    expect(openFor()->assignee_id)->toBeNull();
});

it('rotates fairly in a round-robin queue', function () {
    $queue = SupportTestHelpers::defaultQueue(strategy: AssignmentStrategy::RoundRobin);
    $a = SupportTestHelpers::agentIn($queue);
    $b = SupportTestHelpers::agentIn($queue);
    $c = SupportTestHelpers::agentIn($queue);

    $assigned = collect(range(1, 6))->map(function (int $i) {
        $this->travel(1)->seconds();

        return openFor("user{$i}@example.com")->assignee_id;
    });

    expect($assigned->countBy()->all())->toBe([$a->getKey() => 2, $b->getKey() => 2, $c->getKey() => 2])
        ->and($assigned->take(3)->unique()->count())->toBe(3);
});

it('picks the member with the fewest open tickets', function () {
    $queue = SupportTestHelpers::defaultQueue(strategy: AssignmentStrategy::LeastOpen);
    $busy = SupportTestHelpers::agentIn($queue);
    $free = SupportTestHelpers::agentIn($queue);
    Ticket::factory()->count(3)->create(['queue_id' => $queue->getKey(), 'assignee_id' => $busy->getKey(), 'status' => TicketStatus::Open]);

    expect(openFor()->assignee_id)->toBe($free->getKey());
});

it('skips unavailable, inactive, unauthorized and full members', function () {
    $queue = SupportTestHelpers::defaultQueue(strategy: AssignmentStrategy::RoundRobin);
    SupportTestHelpers::agentIn($queue, available: false);

    $inactive = SupportTestHelpers::agentIn($queue);
    $inactive->forceFill(['is_active' => false])->save();

    $viewer = User::factory()->viewer()->create();
    $queue->members()->attach($viewer->getKey());

    $full = SupportTestHelpers::agentIn($queue, maxOpen: 1);
    Ticket::factory()->create(['queue_id' => $queue->getKey(), 'assignee_id' => $full->getKey(), 'status' => TicketStatus::Open]);

    expect(openFor()->assignee_id)->toBeNull();

    $eligible = SupportTestHelpers::agentIn($queue);
    expect(app(AssignmentEngine::class)->eligibleMembers($queue)->pluck('userId')->all())->toBe([$eligible->getKey()]);
});

it('applies matching rules in order and honours stop_on_match', function () {
    $queue = SupportTestHelpers::defaultQueue();
    $vip = SupportTestHelpers::agentIn($queue);

    AssignmentRule::query()->create([
        'name' => 'VIP domain', 'event' => RuleEvent::Created, 'position' => 1, 'stop_on_match' => true,
        'conditions' => [['field' => 'requester_domain', 'operator' => 'matches_domain', 'value' => 'vip.example']],
        'actions' => [['type' => 'set_priority', 'value' => 'urgent'], ['type' => 'assign_user', 'value' => $vip->getKey()], ['type' => 'add_tags', 'value' => ['vip']]],
    ]);
    AssignmentRule::query()->create([
        'name' => 'Catch all', 'event' => RuleEvent::Created, 'position' => 2,
        'conditions' => [], 'actions' => [['type' => 'set_priority', 'value' => 'low']],
    ]);

    $ticket = openFor('boss@mail.vip.example');
    expect($ticket->priority)->toBe(TicketPriority::Urgent)
        ->and($ticket->assignee_id)->toBe($vip->getKey())
        ->and($ticket->tags()->pluck('name')->all())->toBe(['vip'])
        ->and($ticket->status)->toBe(TicketStatus::Open);

    expect(openFor('someone@example.com')->priority)->toBe(TicketPriority::Low);
});

it('evaluates text operators and routes to another queue', function () {
    SupportTestHelpers::defaultQueue();
    $billing = SupportQueue::factory()->create();

    AssignmentRule::query()->create([
        'name' => 'Billing', 'event' => RuleEvent::Created, 'position' => 1,
        'conditions' => [['field' => 'subject', 'operator' => 'contains', 'value' => 'INVOICE'], ['field' => 'channel', 'operator' => 'in', 'value' => ['email', 'erp']]],
        'actions' => [['type' => 'set_queue', 'value' => $billing->getKey()]],
    ]);

    expect(openFor('a@example.com', ['subject' => 'Question about my invoice'])->queue_id)->toBe($billing->getKey())
        ->and(openFor('b@example.com', ['subject' => 'Other', 'channel' => TicketChannel::Email])->queue_id)->not->toBe($billing->getKey());
});

it('ignores inactive rules and rejects invalid definitions on save', function () {
    SupportTestHelpers::defaultQueue();

    AssignmentRule::query()->create([
        'name' => 'Off', 'event' => RuleEvent::Created, 'position' => 1, 'is_active' => false,
        'conditions' => [], 'actions' => [['type' => 'set_priority', 'value' => 'urgent']],
    ]);

    expect(openFor()->priority)->toBe(TicketPriority::Normal);

    expect(fn () => AssignmentRule::query()->create([
        'name' => 'Bad', 'event' => RuleEvent::Created, 'position' => 1,
        'conditions' => [['field' => 'subject', 'operator' => 'regex', 'value' => '.*']], 'actions' => [['type' => 'set_priority', 'value' => 'low']],
    ]))->toThrow(InvalidRuleDefinition::class);
});
