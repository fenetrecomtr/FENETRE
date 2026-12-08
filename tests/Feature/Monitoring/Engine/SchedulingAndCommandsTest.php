<?php

use App\Enums\Monitoring\HealthState;
use App\Events\Monitoring\MonitoringEngineStopped;
use App\Jobs\Monitoring\RefreshTlsExpiry;
use App\Jobs\Monitoring\RunProbeBatch;
use App\Jobs\Monitoring\RunSingleProbe;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\EngineHealth;
use App\Settings\MonitoringSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    Date::setTestNow(CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC'));
});

/** @return array<string, string> Komut/iş -> cron ifadesi */
function monitoringSchedule(): array
{
    $expressions = [];

    foreach (app(Schedule::class)->events() as $event) {
        /** @var ScheduledEvent $event */
        $name = str_contains($event->command ?? '', 'monitoring:')
            ? trim(str_replace(["'", '"'], '', explode('artisan', (string) $event->command, 2)[1] ?? ''))
            : (string) $event->description;

        if (str_contains($name, 'monitoring:') || str_contains($name, 'RefreshTlsExpiry')) {
            $expressions[$name] = $event->expression;
        }
    }

    return $expressions;
}

it('registers every monitoring task on the scheduler with the planned cadence', function (): void {
    $schedule = monitoringSchedule();

    expect($schedule)->toMatchArray([
        'monitoring:heartbeat' => '* * * * *',
        'monitoring:dispatch-probes' => '* * * * *',
        'monitoring:evaluate' => '* * * * *',
        'monitoring:reconcile' => '* * * * *',
        'monitoring:sync-installations' => '*/5 * * * *',
        'monitoring:rollup' => '5 * * * *',
        'monitoring:rollup --day' => '20 0 * * *',
        'monitoring:prune' => '40 3 * * *',
    ]);

    $tls = collect($schedule)->first(fn (string $expression, string $name): bool => str_contains($name, 'RefreshTlsExpiry'));
    expect($tls)->toBe('10 4 * * *');
});

it('never overlaps the per minute monitoring tasks', function (): void {
    $perMinute = collect(app(Schedule::class)->events())
        ->filter(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'monitoring:') && $event->expression === '* * * * *');

    // Beş görev: heartbeat, dispatch-probes, evaluate, reconcile ve durum sayfası bileşenleri (`monitoring:status-refresh`).
    expect($perMinute)->toHaveCount(5)
        ->and($perMinute->every(fn (ScheduledEvent $event): bool => $event->withoutOverlapping))->toBeTrue();
});

it('dispatches due monitors in small batches onto the probe queue', function (): void {
    Queue::fake();
    InstallationMonitor::factory()->count(23)->create(['next_probe_at' => null]);
    InstallationMonitor::factory()->count(4)->create(['next_probe_at' => now()->addHour()]);

    Artisan::call('monitoring:dispatch-probes');

    Queue::assertPushed(RunProbeBatch::class, 3);
    Queue::assertPushedOn('monitoring', RunProbeBatch::class);
    expect(collect(Queue::pushed(RunProbeBatch::class))->sum(fn (RunProbeBatch $job): int => count($job->monitorIds)))->toBe(23);

    Queue::fake();
    Artisan::call('monitoring:dispatch-probes');
    Queue::assertNothingPushed();
});

it('does nothing while monitoring is disabled in the settings', function (): void {
    Queue::fake();
    InstallationMonitor::factory()->create(['next_probe_at' => null]);
    $settings = app(MonitoringSettings::class);
    $settings->enabled = false;
    $settings->save();

    Artisan::call('monitoring:dispatch-probes');

    Queue::assertNothingPushed();
});

it('probes a single monitor synchronously or through the queue', function (): void {
    EngineFixtures::fakeDns();
    EngineFixtures::fakeCertificate(null);
    Http::fake(['*' => Http::response('OK')]);
    $monitor = EngineFixtures::monitor();
    $monitor->installation->forceFill(['domain' => 'now.example.org'])->saveQuietly();

    expect(Artisan::call('monitoring:probe', ['monitor' => $monitor->public_id, '--sync' => true]))->toBe(0)
        ->and($monitor->fresh()->state)->toBe(HealthState::Up);

    Queue::fake();
    Artisan::call('monitoring:probe', ['monitor' => $monitor->public_id]);
    Queue::assertPushed(RunSingleProbe::class, fn (RunSingleProbe $job): bool => $job->monitorId === $monitor->id);

    expect(Artisan::call('monitoring:probe', ['monitor' => 'missing']))->toBe(1);
});

it('writes the engine heartbeat and announces a stopped engine only once', function (): void {
    Event::fake([MonitoringEngineStopped::class]);
    $engine = app(EngineHealth::class);

    Artisan::call('monitoring:heartbeat');
    expect($engine->isHealthy())->toBeTrue();

    Date::setTestNow(now()->addMinutes(5));
    expect($engine->isHealthy())->toBeFalse();

    Artisan::call('monitoring:evaluate');
    Artisan::call('monitoring:evaluate');
    Event::assertDispatchedTimes(MonitoringEngineStopped::class, 1);

    Artisan::call('monitoring:heartbeat');
    Artisan::call('monitoring:evaluate');
    expect($engine->isHealthy())->toBeTrue();
});

it('treats an engine that never ran as healthy', function (): void {
    expect(app(EngineHealth::class)->isHealthy())->toBeTrue()->and(app(EngineHealth::class)->lastBeatAt())->toBeNull();
});

it('prints the status strip with one row per state', function (): void {
    InstallationMonitor::factory()->up()->count(2)->create();
    InstallationMonitor::factory()->down()->create();

    Artisan::call('monitoring:status');
    $output = Artisan::output();

    expect($output)->toContain(HealthState::Up->getLabel())->toContain(HealthState::Down->getLabel());
});

it('refreshes certificate expiry for probing https monitors', function (): void {
    EngineFixtures::fakeDns();
    $expires = CarbonImmutable::parse('2027-02-01 00:00:00', 'UTC');
    EngineFixtures::fakeCertificate($expires);
    $monitor = EngineFixtures::monitor();
    $monitor->installation->forceFill(['domain' => 'tls.example.org'])->saveQuietly();

    dispatch_sync(new RefreshTlsExpiry);

    expect($monitor->fresh()->tls_expires_at?->equalTo($expires))->toBeTrue();
});
