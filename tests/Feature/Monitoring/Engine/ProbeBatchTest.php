<?php

use App\Enums\Monitoring\HealthState;
use App\Events\Monitoring\GlobalOutageSuspected;
use App\Jobs\Monitoring\RunProbeBatch;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use App\Services\Monitoring\Engine\GlobalOutageGuard;
use App\Services\Monitoring\Engine\ProbeBatchRunner;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    Date::setTestNow(CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC'));
    EngineFixtures::fakeDns();
    EngineFixtures::fakeCertificate(null);
    config(['monitoring.allow_private_targets' => false]);
});

/** @return list<InstallationMonitor> */
function probingMonitors(int $count, array $attributes = []): array
{
    return collect(range(1, $count))->map(function (int $index) use ($attributes): InstallationMonitor {
        $monitor = InstallationMonitor::factory()->up()->create($attributes);
        $monitor->installation->forceFill(['domain' => "site-{$index}.example.org"])->saveQuietly();

        return $monitor;
    })->all();
}

it('probes a batch and feeds every result into the evaluator', function (): void {
    Http::fake(['*' => Http::response('OK', 200)]);
    $monitors = probingMonitors(3);

    $processed = app(ProbeBatchRunner::class)->run(InstallationMonitor::query()->with('installation')->get());

    expect($processed)->toBe(3)
        ->and(ProbeResult::query()->count())->toBe(3)
        ->and(InstallationMonitor::query()->where('state', 'up')->count())->toBe(3);
    Http::assertSentCount(3);
});

it('turns an invalid target into a failed result without any request', function (): void {
    Http::fake();
    [$monitor] = probingMonitors(1);
    $monitor->forceFill(['probe_url' => 'https://user:pw@site-1.example.org/up'])->save();

    app(ProbeBatchRunner::class)->run(InstallationMonitor::query()->with('installation')->get());

    Http::assertNothingSent();
    expect(ProbeResult::query()->sole()->failure_code?->value)->toBe('blocked_target');
});

it('assesses a cycle by the failure ratio and the minimum monitor count', function (): void {
    $guard = app(GlobalOutageGuard::class);
    $fail = fn (int $n): array => array_map(fn () => EngineFixtures::fail(), range(1, $n));
    $ok = fn (int $n): array => array_map(fn () => EngineFixtures::ok(), range(1, $n));

    expect($guard->assess([...$fail(3), ...$ok(2)]))->toBeTrue()
        ->and($guard->assess([...$fail(2), ...$ok(3)]))->toBeFalse()
        ->and($guard->assess($fail(4)))->toBeFalse()
        ->and($guard->assess([...$fail(6), ...$ok(4)]))->toBeTrue();
});

it('suspends a mass failure cycle instead of declaring every installation down', function (): void {
    Event::fake([GlobalOutageSuspected::class]);
    Http::fake(fn () => throw new ConnectionException('cURL error 6: Could not resolve host'));
    probingMonitors(6);

    // Üretim yolu: tur kimliği ve tur büyüklüğü her zaman verilir (RunProbeBatch).
    $processed = app(ProbeBatchRunner::class)->run(InstallationMonitor::query()->with('installation')->get(), 1000, 6);

    expect($processed)->toBe(0)
        ->and(ProbeResult::query()->count())->toBe(0)
        ->and(InstallationMonitor::query()->where('consecutive_failures', '>', 0)->count())->toBe(0)
        ->and(InstallationMonitor::query()->where('state', 'up')->count())->toBe(6);
    Event::assertDispatchedTimes(GlobalOutageSuspected::class, 1);
});

it('releases the brake after five consecutive suspicious cycles', function (): void {
    Event::fake([GlobalOutageSuspected::class]);
    Http::fake(fn () => throw new ConnectionException('cURL error 7: Failed to connect'));
    probingMonitors(6);
    $runner = app(ProbeBatchRunner::class);

    $processed = [];

    foreach (range(1, 6) as $cycle) {
        $processed[] = $runner->run(InstallationMonitor::query()->with('installation')->get(), 2000 + $cycle, 6);
    }

    expect($processed)->toBe([0, 0, 0, 0, 0, 6])
        ->and(ProbeResult::query()->count())->toBe(6);
    Event::assertDispatchedTimes(GlobalOutageSuspected::class, 1);
});

it('resets the brake streak when a healthy cycle follows', function (): void {
    Event::fake([GlobalOutageSuspected::class]);
    probingMonitors(6);
    $runner = app(ProbeBatchRunner::class);
    $monitors = fn () => InstallationMonitor::query()->with('installation')->get();

    $healthy = false;
    Http::fake(function () use (&$healthy) {
        return $healthy ? Http::response('OK') : throw new ConnectionException('cURL error 7: Failed to connect');
    });

    $runner->run($monitors(), 3001, 6);
    $healthy = true;
    $runner->run($monitors(), 3002, 6);
    $healthy = false;
    $runner->run($monitors(), 3003, 6);

    Event::assertDispatchedTimes(GlobalOutageSuspected::class, 2);
});

it('runs the queued batch job and drops jobs that waited too long', function (): void {
    Http::fake(['*' => Http::response('OK')]);
    $monitors = probingMonitors(2);
    $ids = array_map(fn (InstallationMonitor $monitor): int => $monitor->id, $monitors);

    (new RunProbeBatch($ids, now()->getTimestamp() - RunProbeBatch::EXPIRES_AFTER_SECONDS - 5))->handle(app(ProbeBatchRunner::class));
    expect(ProbeResult::query()->count())->toBe(0);

    (new RunProbeBatch($ids, now()->getTimestamp()))->handle(app(ProbeBatchRunner::class));
    expect(ProbeResult::query()->count())->toBe(2);
});

it('skips disabled monitors inside a queued batch', function (): void {
    Http::fake(['*' => Http::response('OK')]);
    [$active, $paused] = probingMonitors(2);
    $paused->forceFill(['is_enabled' => false])->save();

    (new RunProbeBatch([$active->id, $paused->id], now()->getTimestamp()))->handle(app(ProbeBatchRunner::class));

    expect(ProbeResult::query()->pluck('monitor_id')->all())->toBe([$active->id]);
});

it('counts a single http error as a first failure without changing the state', function (): void {
    Http::fake(['*' => Http::response('maintenance page', 503)]);
    [$monitor] = probingMonitors(1);

    app(ProbeBatchRunner::class)->run(InstallationMonitor::query()->with('installation')->get());

    expect($monitor->fresh()->state)->toBe(HealthState::Up)->and($monitor->fresh()->consecutive_failures)->toBe(1);
});
