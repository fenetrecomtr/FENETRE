<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\IncidentOpened;
use App\Events\Monitoring\IncidentResolved;
use App\Events\Monitoring\Live\MonitoringLiveEvent;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Live\LiveBroadcaster;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/../Engine/EngineFixtures.php';

beforeEach(function (): void {
    Date::setTestNow(CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC'));
});

it('broadcasts a live event when a monitor changes its visible state', function (): void {
    Event::fake([MonitoringLiveEvent::class]);

    $monitor = EngineFixtures::monitor();
    $evaluator = app(HealthEvaluator::class);

    $evaluator->onProbe($monitor, EngineFixtures::ok());

    Event::assertDispatched(MonitoringLiveEvent::class, fn (MonitoringLiveEvent $event): bool => $event->kind === 'monitor.state'
        && $event->subject === $monitor->public_id
        && $event->from === HealthState::Pending->value
        && $event->to === HealthState::Up->value);
});

it('opens and resolves incidents on the live stream through the engine events', function (): void {
    Event::fake([MonitoringLiveEvent::class]);

    $monitor = EngineFixtures::monitor();
    $evaluator = app(HealthEvaluator::class);

    $evaluator->onProbe($monitor, EngineFixtures::ok());
    foreach (range(1, 3) as $_) {
        $evaluator->onProbe($monitor->fresh(), EngineFixtures::fail());
    }

    Event::assertDispatched(MonitoringLiveEvent::class, fn (MonitoringLiveEvent $event): bool => $event->kind === 'incident.opened');

    foreach (range(1, 2) as $_) {
        $evaluator->onProbe($monitor->fresh(), EngineFixtures::ok());
    }

    Event::assertDispatched(MonitoringLiveEvent::class, fn (MonitoringLiveEvent $event): bool => $event->kind === 'incident.resolved');
});

it('carries only identifiers and states, never customer data or database ids', function (): void {
    Event::fake([MonitoringLiveEvent::class]);

    // Motor gerçek yolları tetikler: durum değişimi, olay açılışı ve çözülmesi canlı akışa yazılır.
    $monitor = EngineFixtures::monitor();
    $evaluator = app(HealthEvaluator::class);

    $evaluator->onProbe($monitor, EngineFixtures::ok());
    foreach (range(1, 3) as $_) {
        $evaluator->onProbe($monitor->fresh(), EngineFixtures::fail());
    }
    foreach (range(1, 2) as $_) {
        $evaluator->onProbe($monitor->fresh(), EngineFixtures::ok());
    }

    $incident = MonitoringIncident::query()->where('monitor_id', $monitor->id)->firstOrFail();
    $events = Event::dispatched(MonitoringLiveEvent::class)->map(fn (array $args): MonitoringLiveEvent => $args[0]);

    expect($events->pluck('kind')->unique()->all())->toContain('monitor.state', 'incident.opened', 'incident.resolved');

    foreach ($events as $event) {
        $payload = $event->broadcastWith();
        $json = json_encode($payload, JSON_THROW_ON_ERROR);

        expect(array_keys($payload))->toBe(['kind', 'subject', 'from', 'to', 'reason', 'at'])
            ->and($json)->not->toContain((string) $monitor->installation->domain)
            ->and($json)->not->toContain((string) $monitor->installation->label)
            ->and($payload['subject'])->not->toBe((string) $monitor->id)
            ->and($payload['subject'])->not->toBe((string) $incident->id)
            ->and($payload['subject'])->toBeIn([$monitor->public_id, $incident->public_id]);
    }
});

it('publishes on private channels only', function (): void {
    $event = new MonitoringLiveEvent('monitor.state', 'M1', 'up', 'down', null, now()->toIso8601String(), 'M1');

    $names = array_map(fn ($channel): string => $channel->name, $event->broadcastOn());

    expect($names)->toBe(['private-monitoring', 'private-monitoring.monitor.M1'])
        ->and(collect($event->broadcastOn())->every(fn ($channel): bool => $channel instanceof PrivateChannel))->toBeTrue();
});

it('keeps the engine running when the broadcast server is unreachable', function (): void {
    // Reverb'e ulaşılamıyor: yayın hatası yutulur ve günlüğe yazılır, istisna dışarı çıkmaz.
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => 'a',
        'broadcasting.connections.reverb.options.host' => '127.0.0.1', 'broadcasting.connections.reverb.options.port' => 9, 'broadcasting.connections.reverb.options.scheme' => 'http', 'broadcasting.connections.reverb.options.useTLS' => false,
    ]);
    Log::spy();

    $monitor = InstallationMonitor::factory()->down()->create();
    $broadcaster = app(LiveBroadcaster::class);

    $broadcaster->monitorStateChanged(new MonitorStateChanged($monitor, HealthState::Up, HealthState::Down, StateReason::Timeout, null, CarbonImmutable::now()));

    Log::shouldHaveReceived('warning')->once();
});

it('subscribes to the engine events that matter', function (): void {
    expect(Event::hasListeners(MonitorStateChanged::class))->toBeTrue()
        ->and(Event::hasListeners(IncidentOpened::class))->toBeTrue()
        ->and(Event::hasListeners(IncidentResolved::class))->toBeTrue();
});
