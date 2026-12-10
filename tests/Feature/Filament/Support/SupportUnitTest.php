<?php

use App\Enums\Support\TicketStatus;
use App\Filament\Resources\Support\AssignmentRules\RuleFormMapper;
use App\Filament\Resources\Support\CannedResponses\CannedResponseRenderer;
use App\Filament\Resources\Support\Tickets\SlaPresenter;
use App\Filament\Resources\Support\Tickets\TicketTabs;
use App\Models\Support\CannedResponse;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Rules\RuleDefinitionValidator;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

it('formats SLA durations compactly', function (int $seconds, string $expected) {
    app()->setLocale('tr');

    expect(SlaPresenter::duration($seconds))->toBe($expected);
})->with([
    'under a minute' => [20, '<1dk'],
    'minutes' => [45 * 60, '45dk'],
    'hours and minutes' => [(2 * 60 + 14) * 60, '2sa 14dk'],
    'days and hours' => [(26 * 60) * 60, '1g 2sa'],
]);

it('summarises the next SLA target with a colour', function () {
    Carbon::setTestNow('2026-12-07 10:00:00');

    $ticket = Ticket::factory()->status(TicketStatus::Open)->make([
        'first_response_due_at' => now()->addMinutes(30),
        'resolution_due_at' => now()->addHours(8),
    ]);

    expect(SlaPresenter::summary($ticket))->toMatchArray(['color' => 'success', 'target' => 'first_response', 'label' => '30dk']);

    $ticket->first_response_due_at = now()->subMinutes(45);
    $ticket->first_response_breached_at = now()->subMinutes(5);

    expect(SlaPresenter::summary($ticket))->toMatchArray(['color' => 'danger', 'label' => '−45dk']);

    $ticket->first_responded_at = now();

    expect(SlaPresenter::summary($ticket)['target'])->toBe('resolution');
});

it('shows no SLA summary for resolved tickets and marks paused ones', function () {
    $resolved = Ticket::factory()->status(TicketStatus::Resolved)->make(['resolution_due_at' => now()->addHour()]);
    expect(SlaPresenter::summary($resolved))->toBeNull();

    $paused = Ticket::factory()->status(TicketStatus::Pending)->make(['resolution_due_at' => now()->addHour(), 'sla_paused_at' => now()]);
    expect(SlaPresenter::summary($paused)['color'])->toBe('gray');
});

it('scopes ticket tabs consistently', function () {
    $me = User::factory()->support()->create();
    $other = User::factory()->support()->create();

    $mine = Ticket::factory()->status(TicketStatus::Open)->create(['assignee_id' => $me->getKey()]);
    $unassigned = Ticket::factory()->status(TicketStatus::New)->create();
    $waiting = Ticket::factory()->status(TicketStatus::Pending)->create(['assignee_id' => $other->getKey()]);
    $spam = Ticket::factory()->spam()->create();
    $risk = Ticket::factory()->status(TicketStatus::Open)->create(['first_response_warned_at' => now(), 'assignee_id' => $other->getKey()]);
    $trashed = Ticket::factory()->create();
    $trashed->delete();

    $ids = fn (string $tab): array => TicketTabs::apply($tab, Ticket::query(), $me)->pluck('id')->sort()->values()->all();

    expect($ids('mine'))->toBe([$mine->getKey()])
        ->and($ids('unassigned'))->toBe([$unassigned->getKey()])
        ->and($ids('waiting'))->toBe([$waiting->getKey()])
        ->and($ids('sla_risk'))->toBe([$risk->getKey()])
        ->and($ids('spam'))->toBe([$spam->getKey()])
        ->and($ids('trash'))->toBe([$trashed->getKey()])
        // "Açık" sekmesi bekleyen (pending) talepleri de içerir; spam ve silinmişler dışarıda kalır.
        ->and($ids('open'))->toBe(collect([$mine, $unassigned, $waiting, $risk])->map->getKey()->sort()->values()->all())
        ->and(TicketTabs::count('mine', $me))->toBe(1);
});

it('round-trips rule definitions through the form mapper and validator', function () {
    $conditions = [
        ['field' => 'subject', 'operator' => 'contains', 'value' => 'license'],
        ['field' => 'requester_domain', 'operator' => 'in', 'value' => ['a.com', 'b.com']],
        ['field' => 'channel', 'operator' => 'is_empty'],
    ];
    $actions = [
        ['type' => 'set_queue', 'value' => 3],
        ['type' => 'set_priority', 'value' => 'high'],
        ['type' => 'add_tags', 'value' => ['billing']],
        ['type' => 'send_acknowledgement', 'value' => false],
        ['type' => 'mark_spam'],
    ];

    $conditionRows = RuleFormMapper::fromConditions($conditions);
    $actionRows = RuleFormMapper::fromActions($actions);

    expect(RuleFormMapper::toConditions($conditionRows))->toBe($conditions)
        ->and(RuleFormMapper::toActions($actionRows))->toBe($actions);

    app(RuleDefinitionValidator::class)->validate(RuleFormMapper::toConditions($conditionRows), RuleFormMapper::toActions($actionRows));
});

it('casts form identifiers to integers so the validator accepts them', function () {
    $actions = RuleFormMapper::toActions([['type' => 'assign_user', 'user_id' => '12'], ['type' => 'set_category', 'category_id' => '4']]);

    expect($actions)->toBe([['type' => 'assign_user', 'value' => 12], ['type' => 'set_category', 'value' => 4]]);
});

it('fills only whitelisted canned response placeholders in a single pass', function () {
    $response = new CannedResponse;
    $response->setTranslation('body', 'en', 'Hi {{ requester_name }}, ticket {{ticket_no}} by {{agent_name}} {{secret}} {{subject}}');

    $ticket = Ticket::factory()->make(['requester_name' => '{{agent_name}}', 'requester_locale' => 'en', 'ticket_no' => 'TKT-1', 'subject' => 'S']);
    $agent = User::factory()->support()->make(['name' => 'Agent']);

    $text = CannedResponseRenderer::render($response, $ticket, $agent);

    expect($text)->toBe('Hi {{agent_name}}, ticket TKT-1 by Agent {{secret}} S');
});
