<?php

use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Support\Dashboard\MonitoringSnapshot;
use Carbon\CarbonInterval;

it('reports real zeros and no age when the support queue is empty', function () {
    $metrics = app(SupportMetrics::class);

    expect($metrics->openCount()->value)->toBe(0)
        ->and($metrics->urgentCount()->value)->toBe(0)
        ->and($metrics->overdueCount()->value)->toBe(0)
        ->and($metrics->unassignedCount()->value)->toBe(0)
        ->and($metrics->oldestOpenAge()->isEmpty())->toBeTrue();
});

it('counts open, urgent, overdue and unassigned tickets and ignores closed ones and spam', function () {
    $agent = User::factory()->create();
    Ticket::factory()->create(['status' => TicketStatus::Open, 'priority' => TicketPriority::Urgent, 'assignee_id' => $agent->id]);
    Ticket::factory()->create(['status' => TicketStatus::New, 'first_response_due_at' => now()->subHour()]); // gecikmiş, atanmamış
    Ticket::factory()->create(['status' => TicketStatus::Pending, 'resolution_due_at' => now()->subHour(), 'sla_paused_at' => now()->subMinute()]); // SLA durdurulmuş
    Ticket::factory()->create(['status' => TicketStatus::Closed, 'priority' => TicketPriority::Urgent]);
    Ticket::factory()->create(['status' => TicketStatus::Open, 'is_spam' => true]);

    $metrics = app(SupportMetrics::class);

    expect($metrics->openCount()->value)->toBe(3)
        ->and($metrics->urgentCount()->value)->toBe(1)
        ->and($metrics->overdueCount()->value)->toBe(1)
        ->and($metrics->unassignedCount()->value)->toBe(2);
});

it('measures the age of the oldest open ticket', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    Ticket::query()->whereKey($ticket->id)->update(['created_at' => now()->subDays(3)]);

    $age = app(SupportMetrics::class)->oldestOpenAge()->value;

    expect($age)->toBeInstanceOf(CarbonInterval::class)
        ->and((int) $age->totalDays)->toBe(3);
});

it('summarises monitor states for enabled monitors only', function () {
    InstallationMonitor::factory()->up()->count(2)->create();
    InstallationMonitor::factory()->down()->create();
    InstallationMonitor::factory()->degraded()->create();
    InstallationMonitor::factory()->stale()->create();
    InstallationMonitor::factory()->flapping()->create();
    InstallationMonitor::factory()->up()->create(['is_enabled' => false]);

    $metrics = app(MonitoringMetrics::class);

    expect($metrics->snapshot()->value)->toEqual(new MonitoringSnapshot(total: 6, up: 2, degraded: 1, down: 1, stale: 1, flapping: 1, paused: 1))
        ->and($metrics->staleHeartbeatCount()->value)->toBe(1);
});

it('reports a zero snapshot (not unavailable) with no monitors and lists only active incidents', function () {
    $metrics = app(MonitoringMetrics::class);

    expect($metrics->snapshot()->value->total)->toBe(0)
        ->and($metrics->incidents(5)->isEmpty())->toBeTrue();

    $open = MonitoringIncident::factory()->create();
    MonitoringIncident::factory()->acknowledged()->create();
    MonitoringIncident::factory()->resolved()->create();

    $rows = $metrics->incidents(5)->value;

    expect($rows)->toHaveCount(2)
        ->and(collect($rows)->pluck('publicId')->all())->toContain($open->public_id);
});
