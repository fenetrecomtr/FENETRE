<?php

use App\Enums\Comms\NotificationEvent;
use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\MonitorStateChanged;
use App\Listeners\Monitoring\NotifyOnStateChange;
use App\Models\Monitoring\AlertSubscription;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\User;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Engine\IncidentReminders;
use App\Services\Monitoring\Engine\MonitoringNotifier;
use App\Services\Monitoring\Incidents\IncidentManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery\MockInterface;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->now);
    $this->owner = User::factory()->owner()->create();
    $this->monitor = InstallationMonitor::factory()->up()->create();
    $this->sent = [];

    $this->mock(NotificationDispatcher::class, function (MockInterface $mock): void {
        $mock->shouldReceive('dispatch')->andReturnUsing(function (NotificationEvent $event, array $context): DispatchResult {
            $this->sent[] = [$event, $context];

            return new DispatchResult(recipients: count($context['recipients']));
        });
    });
});

function stateChange(InstallationMonitor $monitor, ?HealthState $from, HealthState $to, StateReason $reason = StateReason::ConnectionFailed, ?MonitoringIncident $incident = null): MonitorStateChanged
{
    return new MonitorStateChanged($monitor, $from, $to, $reason, $incident, CarbonImmutable::now());
}

it('maps state changes to catalog events', function (HealthState $from, HealthState $to, ?NotificationEvent $expected): void {
    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, $from, $to));

    expect(collect($this->sent)->map(fn (array $pair): NotificationEvent => $pair[0])->first())->toBe($expected);
})->with([
    'down' => [HealthState::Up, HealthState::Down, NotificationEvent::MonitoringInstallationDown],
    'degraded' => [HealthState::Up, HealthState::Degraded, NotificationEvent::MonitoringInstallationDegraded],
    'stale' => [HealthState::Up, HealthState::Stale, NotificationEvent::MonitoringInstallationStale],
    'flapping' => [HealthState::Up, HealthState::Flapping, NotificationEvent::MonitoringInstallationFlapping],
    'recovered from down' => [HealthState::Down, HealthState::Up, NotificationEvent::MonitoringInstallationRecovered],
    'recovered from stale' => [HealthState::Stale, HealthState::Up, NotificationEvent::MonitoringInstallationRecovered],
]);

it('stays silent for transitions that are not alerts', function (HealthState $from, HealthState $to): void {
    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, $from, $to));

    expect($this->sent)->toBe([]);
})->with([
    'first success' => [HealthState::Pending, HealthState::Up],
    'into maintenance' => [HealthState::Up, HealthState::Maintenance],
    'paused' => [HealthState::Up, HealthState::Paused],
    'pending' => [HealthState::Maintenance, HealthState::Pending],
]);

it('sends the placeholders the catalog templates expect', function (): void {
    $this->monitor->installation->forceFill(['label' => 'Main Site', 'domain' => 'main.example.org'])->saveQuietly();

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor->fresh('installation'), HealthState::Up, HealthState::Down, StateReason::Timeout));

    [[$event, $context]] = $this->sent;

    expect($event)->toBe(NotificationEvent::MonitoringInstallationDown)
        ->and($context['data']['installation.name'])->toBe('Main Site')
        ->and($context['data']['installation.domain'])->toBe('main.example.org')
        ->and((string) $context['data']['reason'])->toBe(StateReason::Timeout->getLabel())
        ->and($context['data']['since'])->toBeInstanceOf(CarbonImmutable::class)
        ->and($context['subject']->is($this->monitor->installation))->toBeTrue()
        ->and($context['recipients'])->toHaveCount(1)
        ->and($context['recipients'][0]->is($this->owner))->toBeTrue();
});

it('counts the up/down flips of the recent probes in the flapping notification', function (): void {
    foreach ([true, false, true, true, false] as $offset => $ok) {
        $factory = ProbeResult::factory()->state(['monitor_id' => $this->monitor->getKey(), 'checked_at' => $this->now->subMinutes(10 - $offset)]);
        ($ok ? $factory : $factory->failed())->create();
    }

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Flapping));

    expect($this->sent[0][1]['data']['transitions'])->toBe(3);
});

it('stays silent for monitors with notifications switched off', function (): void {
    $this->monitor->forceFill(['notifications_enabled' => false])->save();

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Down));

    expect($this->sent)->toBe([]);
});

it('suppresses notifications during maintenance windows that ask for it', function (bool $suppress, int $expected): void {
    MaintenanceWindow::factory()->activeNow()->create(['starts_at' => $this->now->subMinutes(5), 'suppress_notifications' => $suppress]);

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Down));

    expect($this->sent)->toHaveCount($expected);
})->with([[true, 0], [false, 1]]);

it('never notifies inactive users', function (): void {
    User::factory()->owner()->create(['is_active' => false]);

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Down));

    expect($this->sent[0][1]['recipients'])->toHaveCount(1);
});

it('applies alert subscription preferences', function (): void {
    $quiet = User::factory()->owner()->create();
    AlertSubscription::factory()->create(['user_id' => $quiet->id, 'channel' => AlertChannel::Mail, 'min_state' => HealthState::Down, 'notify_flapping' => false, 'notify_stale' => false, 'notify_recovery' => false]);
    $notifier = app(MonitoringNotifier::class);

    $notifier->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Degraded));
    $notifier->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Down));
    $notifier->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Flapping));
    $notifier->stateChanged(stateChange($this->monitor, HealthState::Down, HealthState::Up));

    // Her çağrı (olay => alıcı kimlikleri): varsayılanlı sahip dört olayın hepsini alır; abonelikli kullanıcı yalnız
    // "kapalı" bildirimini (kendi kanal grubuyla ayrı çağrıda) alır.
    $deliveries = array_map(
        fn (array $pair): array => [$pair[0], array_map(fn (User $user): int => $user->getKey(), $pair[1]['recipients'])],
        $this->sent,
    );

    expect($deliveries)->toBe([
        [NotificationEvent::MonitoringInstallationDegraded, [$this->owner->getKey()]],
        [NotificationEvent::MonitoringInstallationDown, [$this->owner->getKey()]],
        [NotificationEvent::MonitoringInstallationDown, [$quiet->getKey()]],
        [NotificationEvent::MonitoringInstallationFlapping, [$this->owner->getKey()]],
        [NotificationEvent::MonitoringInstallationRecovered, [$this->owner->getKey()]],
    ]);
});

it('does not notify when nobody wants the alert', function (): void {
    User::query()->update(['is_active' => false]);

    expect(app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Up, HealthState::Down)))->toBeNull()
        ->and($this->sent)->toBe([]);
});

it('reports the downtime when a monitor recovers', function (): void {
    $incident = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create([
        'started_at' => $this->now->subHour(),
        'resolved_at' => $this->now,
        'duration_seconds' => 3600,
        'status' => 'resolved',
    ]);

    app(MonitoringNotifier::class)->stateChanged(stateChange($this->monitor, HealthState::Down, HealthState::Up, StateReason::Healthy, $incident));

    expect($this->sent[0][1]['data']['duration'])->toBe('1 saat');
});

it('is wired to the evaluator through the queued listener', function (): void {
    Event::fake([MonitorStateChanged::class]);
    $monitor = EngineFixtures::monitor();

    // İlk başarılı denetim (Pending -> Up) durum değişikliği olayını yayınlar; dinleyici kuyruklu bağlıdır.
    app(HealthEvaluator::class)->onProbe($monitor, EngineFixtures::ok($this->now));

    Event::assertDispatched(MonitorStateChanged::class);
    Event::assertListening(MonitorStateChanged::class, NotifyOnStateChange::class);
    expect((new NotifyOnStateChange(app(MonitoringNotifier::class)))->viaQueue())->toBe('monitoring-notify');
});

it('reminds about unacknowledged down incidents at the configured interval only', function (): void {
    $down = InstallationMonitor::factory()->down()->create(['state_since' => $this->now->subHours(3)]);
    $incident = app(IncidentManager::class)->open($down, HealthState::Down, StateReason::ConnectionFailed, $this->now->subHours(3));
    $reminders = app(IncidentReminders::class);

    expect($reminders->sweep($this->now))->toBe(1);

    $incident->refresh();
    expect($incident->notification_count)->toBe(1)->and($incident->last_notified_at->equalTo($this->now))->toBeTrue();

    expect($reminders->sweep($this->now->addMinutes(30)))->toBe(0)
        ->and($reminders->sweep($this->now->addMinutes(61)))->toBe(1);

    app(IncidentManager::class)->acknowledge($incident);

    expect($reminders->sweep($this->now->addHours(5)))->toBe(0);
});

it('does not remind about degraded or recovered monitors', function (): void {
    $degraded = InstallationMonitor::factory()->degraded()->create();
    app(IncidentManager::class)->open($degraded, HealthState::Degraded, null, $this->now->subHours(5));

    expect(app(IncidentReminders::class)->sweep($this->now))->toBe(0);
});

it('loads recipients and maintenance once per reminder sweep instead of once per incident', function (): void {
    foreach (range(1, 3) as $ignored) {
        $monitor = InstallationMonitor::factory()->down()->create(['state_since' => $this->now->subHours(3)]);
        app(IncidentManager::class)->open($monitor, HealthState::Down, StateReason::ConnectionFailed, $this->now->subHours(3));
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(IncidentReminders::class)->sweep($this->now);
    $subscriptionQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'monitoring_alert_subscriptions'))->count();
    DB::disableQueryLog();

    expect($subscriptionQueries)->toBe(1);
});
