<?php

use App\Enums\Support\TicketStatus;

it('allows only the documented transitions', function (TicketStatus $from, array $allowed) {
    expect($from->allowedTransitions())->toEqualCanonicalizing($allowed);

    foreach (TicketStatus::cases() as $to) {
        expect($from->canTransitionTo($to))->toBe(in_array($to, $allowed, true));
    }
})->with([
    'new' => [TicketStatus::New, [TicketStatus::Open, TicketStatus::Pending, TicketStatus::OnHold, TicketStatus::Resolved, TicketStatus::Merged]],
    'open' => [TicketStatus::Open, [TicketStatus::Pending, TicketStatus::OnHold, TicketStatus::Resolved, TicketStatus::Merged]],
    'pending' => [TicketStatus::Pending, [TicketStatus::Open, TicketStatus::OnHold, TicketStatus::Resolved, TicketStatus::Merged]],
    'on_hold' => [TicketStatus::OnHold, [TicketStatus::Open, TicketStatus::Pending, TicketStatus::Resolved, TicketStatus::Merged]],
    'resolved' => [TicketStatus::Resolved, [TicketStatus::Open, TicketStatus::Closed]],
    'closed' => [TicketStatus::Closed, []],
    'merged' => [TicketStatus::Merged, []],
]);

it('keeps closed and merged permanent and pauses the SLA only while pending', function () {
    expect(TicketStatus::Closed->isTerminal())->toBeTrue()
        ->and(TicketStatus::Merged->isTerminal())->toBeTrue()
        ->and(TicketStatus::Resolved->isTerminal())->toBeFalse()
        ->and(TicketStatus::Pending->pausesSla())->toBeTrue()
        ->and(TicketStatus::OnHold->pausesSla())->toBeFalse()
        ->and(TicketStatus::openStates())->toBe([TicketStatus::New, TicketStatus::Open, TicketStatus::Pending, TicketStatus::OnHold]);
});
