<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\GlobalOutageSuspected;
use App\Events\Monitoring\MonitoringEngineStopped;
use App\Events\Monitoring\TlsExpiryApproaching;
use App\Http\Controllers\Api\Monitoring\HeartbeatController;
use App\Jobs\Monitoring\RunProbeBatch;
use App\Models\Customer;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use App\Models\User;
use App\Services\Monitoring\Engine\EngineHealth;
use App\Services\Monitoring\Engine\EngineWatchdog;
use App\Services\Monitoring\Engine\GlobalOutageGuard;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use App\Services\Monitoring\Engine\ProbeBatchRunner;
use App\Services\Monitoring\Passive\HeartbeatService;
use App\Services\Monitoring\Passive\PassiveSignalRecorder;
use App\Services\Monitoring\Probe\ProbeResultDto;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/../Engine/EngineFixtures.php';

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->now);
    EngineFixtures::fakeDns();
    EngineFixtures::fakeCertificate(null);
    Cache::flush();
});

function fleet(int $count): array
{
    return collect(range(1, $count))->map(function (int $index): InstallationMonitor {
        $monitor = InstallationMonitor::factory()->up()->create();
        $monitor->installation->forceFill(['domain' => "fleet-{$index}.example.org"])->saveQuietly();

        return $monitor;
    })->all();
}

describe('round based global outage brake (B-03)', function (): void {
    it('decides over the whole round instead of each batch of ten', function (): void {
        Event::fake([GlobalOutageSuspected::class]);
        $guard = app(GlobalOutageGuard::class);
        $ok = fn (int $n): array => array_map(fn () => EngineFixtures::ok(), range(1, $n));
        $fail = fn (int $n): array => array_map(fn () => EngineFixtures::fail(), range(1, $n));

        // 20 izleyicilik tur: ilk grupta 6 başarısız tek başına yeterli sayı sağlar; ikinci grup da turun parçasıdır.
        $first = $guard->shouldIgnoreRound(1000, [...$fail(6), ...$ok(4)], 20);
        $second = $guard->shouldIgnoreRound(1000, $fail(10), 20);

        expect($first)->toBeTrue()->and($second)->toBeTrue();
        Event::assertDispatchedTimes(GlobalOutageSuspected::class, 1);
    });

    it('counts the streak per round, not per batch', function (): void {
        Event::fake([GlobalOutageSuspected::class]);
        $guard = app(GlobalOutageGuard::class);
        $fail = fn (int $n): array => array_map(fn () => EngineFixtures::fail(), range(1, $n));

        // Tek turda 8 şüpheli grup: seri sayacı yalnız bir kez artar, fren turun tamamı için tutulur.
        $decisions = [];

        foreach (range(1, 8) as $batch) {
            $decisions[] = $guard->shouldIgnoreRound(2000, $fail(10), 80);
        }

        expect(array_unique($decisions))->toBe([true]);

        // Sonraki turlar sayacı artırır; MAX_STREAK (5) turdan sonra fren bırakılır.
        $rounds = [];

        foreach (range(2001, 2006) as $round) {
            $rounds[] = $guard->shouldIgnoreRound($round, $fail(10), 10);
        }

        expect($rounds)->toBe([true, true, true, true, false, false]);
    });

    it('never ignores a small fleet below the minimum monitor count', function (): void {
        $guard = app(GlobalOutageGuard::class);

        expect($guard->shouldIgnoreRound(3000, [EngineFixtures::fail(), EngineFixtures::fail(), EngineFixtures::fail()], 3))->toBeFalse();
    });

    it('passes the round to the guard from the queued batch job', function (): void {
        Http::fake(fn () => throw new ConnectionException('cURL error 7: Failed to connect'));
        $monitors = fleet(6);
        $ids = array_map(fn (InstallationMonitor $monitor): int => $monitor->id, $monitors);

        (new RunProbeBatch($ids, now()->getTimestamp(), 6))->handle(app(ProbeBatchRunner::class), app(EngineHealth::class));

        expect(ProbeResult::query()->count())->toBe(0)
            ->and(Cache::get(EngineHealth::WORKER_KEY))->toBe($this->now->getTimestamp());
    });
});

describe('batch time budget (B-09)', function (): void {
    it('defers monitors it could not reach within the time budget to the next round', function (): void {
        Http::fake(['*' => Http::response('OK')]);
        config(['monitoring.batch_budget_seconds' => 0]);
        fleet(3);
        InstallationMonitor::query()->update(['next_probe_at' => now()->addHour()]);

        // Bütçe 0: ilk denetim sonrası kalanlar ertelenmez ise tüm tur kaybolurdu; burada hiçbiri yapılmaz, hepsi hemen yeniden planlanır.
        $processed = app(ProbeBatchRunner::class)->run(InstallationMonitor::query()->with('installation')->get());

        expect($processed)->toBe(0)
            ->and(InstallationMonitor::query()->where('next_probe_at', '<=', now())->count())->toBe(3);
    });
});

describe('provisioning (B-04, B-05)', function (): void {
    it('does not resurrect a monitor an admin deleted when a passive signal arrives', function (): void {
        $monitor = EngineFixtures::monitor();
        $monitor->delete();

        $recorded = app(PassiveSignalRecorder::class)->record($monitor->installation, 'check', '1.0.0', $this->now);

        expect($recorded)->toBeFalse()
            ->and(InstallationMonitor::withTrashed()->find($monitor->id)->trashed())->toBeTrue();
    });

    it('revives the monitor when the installation itself is restored', function (): void {
        $monitor = EngineFixtures::monitor();
        $installation = $monitor->installation;

        $installation->delete();
        $installation->restore();

        expect(InstallationMonitor::query()->find($monitor->id))->not->toBeNull();
    });

    it('keeps explicit manual re-adding working', function (): void {
        $monitor = EngineFixtures::monitor();
        $monitor->delete();

        app(MonitorProvisioner::class)->ensureFor($monitor->installation);

        expect(InstallationMonitor::query()->find($monitor->id))->not->toBeNull();
    });

    it('opens the monitor immediately when a new installation is created', function (): void {
        expect(config('monitoring.provision_on_create'))->toBeTrue();

        $customer = Customer::query()->create(['type' => 'organization', 'name' => 'Yeni A.Ş.', 'locale' => 'tr']);
        $installation = $customer->installations()->create(['label' => 'Ana', 'domain' => 'ana.example.org']);

        expect(InstallationMonitor::query()->where('installation_id', $installation->id)->exists())->toBeTrue();
    });
});

describe('critical administrator alerts (B-06)', function (): void {
    it('notifies staff when a global outage is suspected', function (): void {
        $owner = User::factory()->owner()->create();

        GlobalOutageSuspected::dispatch(8, 10, 1);

        $notification = $owner->notifications()->first();
        expect($notification)->not->toBeNull()
            ->and($notification->data['title'])->toBe(__('monitoring_engine.critical.outage_title'))
            ->and($notification->data['body'])->toContain('8')->toContain('10');
    });

    it('notifies staff when the engine stops, naming the worker as cause', function (): void {
        $owner = User::factory()->owner()->create();

        MonitoringEngineStopped::dispatch(null, 'worker');

        expect($owner->notifications()->first()->data['body'])->toBe(__('monitoring_engine.critical.stopped_body_worker', ['queue' => (string) config('monitoring.queues.probe')]));
    });

    it('does not notify users without monitoring access', function (): void {
        $editor = User::factory()->editor()->create();

        GlobalOutageSuspected::dispatch(8, 10, 1);

        expect($editor->notifications()->count())->toBe(0);
    });

    it('warns once per certificate when the expiry enters the warning window', function (): void {
        Event::fake([TlsExpiryApproaching::class]);
        $monitor = EngineFixtures::monitor(['state' => 'up', 'health' => 'up']);
        $evaluator = app(HealthEvaluator::class);
        $expires = $this->now->addDays(10);

        foreach ([0, 1] as $minute) {
            $evaluator->onProbe($monitor, new ProbeResultDto(ProbeOutcome::Ok, $this->now->addMinutes($minute), httpStatus: 200, latencyMs: 100, tlsExpiresAt: $expires));
        }

        Event::assertDispatchedTimes(TlsExpiryApproaching::class, 1);

        // Yenilenen sertifika (yeni bitiş tarihi) uzak olduğundan yeniden uyarmaz; yaklaşınca uyarır.
        $evaluator->onProbe($monitor->fresh(), new ProbeResultDto(ProbeOutcome::Ok, $this->now->addMinutes(2), httpStatus: 200, latencyMs: 100, tlsExpiresAt: $this->now->addDays(90)));
        Event::assertDispatchedTimes(TlsExpiryApproaching::class, 1);
    });

    it('does not warn about a certificate that is far from expiring', function (): void {
        Event::fake([TlsExpiryApproaching::class]);
        $monitor = EngineFixtures::monitor(['state' => 'up', 'health' => 'up']);

        app(HealthEvaluator::class)->onProbe($monitor, new ProbeResultDto(ProbeOutcome::Ok, $this->now, httpStatus: 200, latencyMs: 100, tlsExpiresAt: $this->now->addDays(60)));

        Event::assertNotDispatched(TlsExpiryApproaching::class);
    });

    it('delivers the tls warning as an administrator notification', function (): void {
        $owner = User::factory()->owner()->create();
        $monitor = EngineFixtures::monitor();

        TlsExpiryApproaching::dispatch($monitor, $this->now->addDays(5), 5);

        expect($owner->notifications()->first()->data['title'])->toBe(__('monitoring_engine.critical.tls_title'));
    });
});

describe('dead man switch and worker pulse (B-06, B-07)', function (): void {
    it('treats a worker that never started the dispatched jobs as stopped', function (): void {
        $engine = app(EngineHealth::class);

        expect($engine->workerHealthy())->toBeTrue();

        $engine->markDispatched($this->now);
        $engine->markWorkerActive($this->now->subMinutes(10));
        $later = $this->now->addMinutes(10);

        expect($engine->workerHealthy($later))->toBeFalse()
            ->and($engine->isHealthy($later))->toBeFalse()
            ->and($engine->stoppedCause($later))->toBe('worker');

        $engine->markWorkerActive($this->now->addMinutes(1));

        expect($engine->workerHealthy($later))->toBeTrue();
    });

    it('does not call the worker stopped right after dispatch, before it picked the jobs up', function (): void {
        $engine = app(EngineHealth::class);

        $engine->markDispatched($this->now);

        expect($engine->workerHealthy($this->now->addSeconds(5)))->toBeTrue();
    });

    it('announces a stopped engine once from the independent watchdog', function (): void {
        Event::fake([MonitoringEngineStopped::class]);
        $engine = app(EngineHealth::class);
        $engine->beat($this->now->subMinutes(30));
        $watchdog = app(EngineWatchdog::class);

        expect($watchdog->check(force: true))->toBeTrue()
            ->and($watchdog->check(force: true))->toBeFalse();

        Event::assertDispatchedTimes(MonitoringEngineStopped::class, 1);

        $engine->beat($this->now);
        $watchdog->check(force: true);

        expect(Cache::has(EngineWatchdog::STOPPED_FLAG))->toBeFalse();
    });

    it('throttles unforced watchdog checks to one real check per minute', function (): void {
        $engine = app(EngineHealth::class);
        $engine->beat($this->now->subMinutes(30));
        $watchdog = app(EngineWatchdog::class);

        Event::fake([MonitoringEngineStopped::class]);
        $watchdog->check();
        Cache::forget(EngineWatchdog::STOPPED_FLAG);
        $watchdog->check();

        Event::assertDispatchedTimes(MonitoringEngineStopped::class, 1);
    });

    it('lets the heartbeat endpoint trigger the watchdog', function (): void {
        Event::fake([MonitoringEngineStopped::class]);
        app(EngineHealth::class)->beat($this->now->subMinutes(30));

        // Uç ortam ayarıyla kapalıyken rota kayıtlı değildir; denetleyici doğrudan çağrılır. Bilinmeyen token 404 verir.
        expect(fn () => app(HeartbeatController::class)(Request::create('/hb', 'POST'), app(HeartbeatService::class), app(EngineWatchdog::class), str_repeat('a', 48)))
            ->toThrow(NotFoundHttpException::class);

        Event::assertDispatchedTimes(MonitoringEngineStopped::class, 1);
    });

    it('marks dispatched work so the worker pulse can be judged', function (): void {
        Bus::fake();
        InstallationMonitor::factory()->count(2)->create(['next_probe_at' => null]);

        $this->artisan('monitoring:dispatch-probes')->assertSuccessful();

        expect(Cache::get(EngineHealth::DISPATCH_KEY))->toBe($this->now->getTimestamp());
        Bus::assertDispatched(RunProbeBatch::class, fn (RunProbeBatch $job): bool => $job->roundSize === 2);
    });
});

describe('heartbeat status (B-13)', function (): void {
    it('degrades a passive monitor when the client reports a failure and clears it on recovery', function (): void {
        $monitor = EngineFixtures::monitor(['probe_enabled' => false, 'health' => 'up', 'state' => 'up', 'state_reason' => 'healthy']);
        $recorder = app(PassiveSignalRecorder::class);

        $recorder->record($monitor->installation, 'heartbeat', null, $this->now, false);

        expect($monitor->fresh())
            ->state->toBe(HealthState::Degraded)
            ->state_reason->toBe(StateReason::ClientReportedFailure);

        // Aynı dakikada gelen düzelme bildirimi kısıtlamaya takılmaz.
        $recorder->record($monitor->installation, 'heartbeat', null, $this->now->addSeconds(5), true);

        expect($monitor->fresh()->state)->toBe(HealthState::Up);
    });

    it('does not turn a manual monitor into a license monitor on heartbeat', function (): void {
        $monitor = EngineFixtures::monitor(['source' => 'manual']);

        app(PassiveSignalRecorder::class)->record($monitor->installation, 'heartbeat', null, $this->now);

        expect($monitor->fresh()->source->value)->toBe('manual');
    });
});

describe('retry marker (B-13)', function (): void {
    it('marks the confirmation probe that follows a first failure as a retry', function (): void {
        $monitor = EngineFixtures::monitor(['state' => 'up', 'health' => 'up']);
        $evaluator = app(HealthEvaluator::class);

        $evaluator->onProbe($monitor, EngineFixtures::fail($this->now));
        $evaluator->onProbe($monitor->fresh(), EngineFixtures::fail($this->now->addSeconds(30)));

        $flags = ProbeResult::query()->orderBy('checked_at')->pluck('is_retry')->map(fn ($flag): bool => (bool) $flag)->all();

        expect($flags)->toBe([false, true]);
    });
});
