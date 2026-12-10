<?php

use App\Enums\Comms\NotificationEvent;
use App\Events\Dashboard\DashboardDomainChanged;
use App\Models\Comms\UserNotificationPreference;
use App\Models\Dashboard\DashboardPreference;
use App\Models\User;
use App\Policies\DashboardPreferencePolicy;
use App\Policies\NotificationPreferencePolicy;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Support\Dashboard\Cache\DashboardEpoch;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\SecurityAlert;
use App\Support\Dashboard\Security\AlertSeverity;
use App\Support\Dashboard\Security\SecurityAlertKey;
use App\Support\Dashboard\Security\SecurityAlertNotifier;
use Carbon\CarbonImmutable;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(fn () => DashboardEpoch::reset());

describe('broadcast authorization endpoint', function () {
    it('is rate limited per the configured attempts per minute', function () {
        $route = collect(Route::getRoutes()->getRoutes())->first(fn ($route) => $route->uri() === 'broadcasting/auth');

        $limit = (int) config('panel.realtime.auth_attempts_per_minute');

        expect($route->gatherMiddleware())->toContain('throttle:'.$limit.',1')
            ->and($route->gatherMiddleware())->toContain('web');
    });

    it('answers 429 once the limit is exhausted', function () {
        $user = User::factory()->owner()->create();

        foreach (range(1, (int) config('panel.realtime.auth_attempts_per_minute')) as $_) {
            $this->actingAs($user)->postJson('/broadcasting/auth', ['channel_name' => 'private-panel.customers', 'socket_id' => '1.2']);
        }

        $this->actingAs($user)->postJson('/broadcasting/auth', ['channel_name' => 'private-panel.customers', 'socket_id' => '1.2'])->assertStatus(429);
    });
});

describe('custom range cache', function () {
    /** Süzgeci kullanan küçük ölçüm kaynağı. */
    function dashRangeSource(): object
    {
        return new class
        {
            use RemembersMetric;

            public function read(DashboardFilter $filter, int $ttl = 300): MetricResult
            {
                return $this->remember(DashboardDomain::Payments, 'range_probe', $filter, $ttl, fn (): MetricResult => MetricResult::value(1));
            }
        };
    }

    beforeEach(function () {
        // Süre sınaması için süreleri kaydeden gerçek (veritabanı) önbellek sürücüsü gerekir.
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');
        Cache::flush();
    });

    it('keeps custom range results and their stale copy only for the short custom lifetime', function () {
        config(['panel.dashboard.custom_range_ttl' => 30]);
        $custom = DashboardFilter::custom(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-31'));

        dashRangeSource()->read($custom);

        $key = 'dashboard:payments:range_probe:1:'.$custom->hash();
        $staleKey = 'dashboard:payments:range_probe:stale:'.$custom->hash();
        $fresh = DB::table('cache')->where('key', 'like', '%'.$key)->value('expiration');
        $stale = DB::table('cache')->where('key', 'like', '%'.$staleKey)->value('expiration');

        expect($fresh)->not->toBeNull()
            ->and($stale)->not->toBeNull()
            ->and((int) $fresh)->toBeGreaterThan(now()->timestamp)
            ->and((int) $fresh)->toBeLessThanOrEqual(now()->addSeconds(31)->timestamp)
            ->and((int) $stale)->toBeGreaterThan(now()->timestamp)
            ->and((int) $stale)->toBeLessThanOrEqual(now()->addSeconds(31)->timestamp);
    });

    it('caches preset ranges with the normal freshness and a longer stale copy', function () {
        $preset = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

        dashRangeSource()->read($preset);

        $staleKey = 'dashboard:payments:range_probe:stale:'.$preset->hash();
        $stale = DB::table('cache')->where('key', 'like', '%'.$staleKey)->value('expiration');

        expect($stale)->not->toBeNull()
            ->and((int) $stale)->toBeGreaterThan(now()->addSeconds(600)->timestamp);
    });
});

describe('preference repository', function () {
    it('reads the preference row once per request and refreshes it after a write', function () {
        $user = User::factory()->owner()->create();
        DashboardPreference::factory()->create(['user_id' => $user->id]);
        $repository = app(DashboardPreferenceRepository::class);

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        foreach (range(1, 14) as $_) {
            $repository->forUser($user);
        }

        expect($queries)->toBe(1);

        $repository->saveLayout($user, ['customer_stats'], [], []);

        expect($repository->forUser($user)->layout['order'])->toBe(['customer_stats']);
    });

    it('is bound once per request (scoped) so every widget shares one memo', function () {
        $first = app(DashboardPreferenceRepository::class);

        expect(app(DashboardPreferenceRepository::class))->toBe($first);

        // Her istekte (kapsam) yeni örnek: tekil bağlama olsaydı bu örnek korunurdu.
        app()->forgetScopedInstances();

        expect(app(DashboardPreferenceRepository::class))->not->toBe($first);
    });
});

describe('preference policies', function () {
    it('lets only the owner read, change or delete a dashboard preference', function () {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->owner()->create();
        $preference = DashboardPreference::factory()->create(['user_id' => $owner->id]);
        $policy = new DashboardPreferencePolicy;

        expect($policy->view($owner, $preference))->toBeTrue()
            ->and($policy->update($owner, $preference))->toBeTrue()
            ->and($policy->delete($owner, $preference))->toBeTrue()
            ->and($policy->view($other, $preference))->toBeFalse()
            ->and($policy->update($other, $preference))->toBeFalse()
            ->and($policy->delete($other, $preference))->toBeFalse()
            ->and($policy->viewAny($owner))->toBeFalse();
    });

    it('denies an inactive owner and is discovered for the model', function () {
        $inactive = User::factory()->owner()->inactive()->create();
        $preference = DashboardPreference::factory()->create(['user_id' => $inactive->id]);

        expect((new DashboardPreferencePolicy)->view($inactive, $preference))->toBeFalse()
            ->and(Gate::getPolicyFor(DashboardPreference::class))->toBeInstanceOf(DashboardPreferencePolicy::class);
    });

    it('keeps notification preferences personal', function () {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->owner()->create();
        $preference = new UserNotificationPreference(['user_id' => $owner->id, 'event' => 'x', 'channel' => 'mail', 'is_enabled' => true]);
        $policy = new NotificationPreferencePolicy;

        expect($policy->view($owner, $preference))->toBeTrue()
            ->and($policy->update($owner, $preference))->toBeTrue()
            ->and($policy->update($other, $preference))->toBeFalse()
            ->and($policy->delete($other, $preference))->toBeFalse()
            ->and($policy->viewAny($owner))->toBeFalse();
    });
});

describe('security alert notifications', function () {
    function dashAlert(SecurityAlertKey $key, AlertSeverity $severity, string $detail): SecurityAlert
    {
        return new SecurityAlert($key->value, $severity->value, $detail);
    }

    beforeEach(function () {
        Cache::flush();
        $this->dispatcher = Mockery::mock(NotificationDispatcher::class);
        $this->notifier = new SecurityAlertNotifier($this->dispatcher);
    });

    it('notifies a critical alert on the first evaluation and only once per outage', function () {
        $this->dispatcher->shouldReceive('dispatch')->once()->andReturn(new DispatchResult)->with(NotificationEvent::SystemHealthCheckFailed, Mockery::on(fn (array $context): bool => isset($context['data']['check.name'], $context['data']['reason'])));
        $alert = dashAlert(SecurityAlertKey::DebugMode, AlertSeverity::Critical, 'enabled');

        expect($this->notifier->notify([$alert]))->toBe(['debug_mode'])
            ->and($this->notifier->notify([$alert]))->toBe([])
            ->and($this->notifier->notify([$alert]))->toBe([]);
    });

    it('notifies an infrastructure alert only after consecutive failures', function () {
        config(['panel.realtime.notify_after_failures' => 3]);
        $this->dispatcher->shouldReceive('dispatch')->once()->andReturn(new DispatchResult);
        $alert = dashAlert(SecurityAlertKey::Realtime, AlertSeverity::Warning, 'unreachable');

        expect($this->notifier->notify([$alert]))->toBe([])
            ->and($this->notifier->notify([$alert]))->toBe([])
            ->and($this->notifier->notify([$alert]))->toBe(['realtime'])
            ->and($this->notifier->notify([$alert]))->toBe([]);
    });

    it('restarts the streak when the alert clears in between', function () {
        config(['panel.realtime.notify_after_failures' => 2]);
        $this->dispatcher->shouldReceive('dispatch')->once()->andReturn(new DispatchResult);
        $alert = dashAlert(SecurityAlertKey::Realtime, AlertSeverity::Warning, 'unreachable');

        $this->notifier->notify([$alert]);
        $this->notifier->notify([]);

        expect($this->notifier->notify([$alert]))->toBe([])
            ->and($this->notifier->notify([$alert]))->toBe(['realtime']);
    });

    it('does not notify non-critical, non-infrastructure alerts', function () {
        $this->dispatcher->shouldNotReceive('dispatch');

        foreach (range(1, 5) as $_) {
            $this->notifier->notify([dashAlert(SecurityAlertKey::LockedAccounts, AlertSeverity::Warning, 'locked')]);
        }
    });

    it('survives a failing notification pipeline', function () {
        $this->dispatcher->shouldReceive('dispatch')->andThrow(new RuntimeException('hat kapali'));

        expect($this->notifier->notify([dashAlert(SecurityAlertKey::DebugMode, AlertSeverity::Critical, 'enabled')]))->toBe([]);
    });
});

describe('bulk import signals', function () {
    it('pauses domain signals while an import chunk runs and emits one signal afterwards', function () {
        Event::fake([DashboardDomainChanged::class]);
        config(['panel.realtime.enabled' => true]);

        $job = Mockery::mock(Job::class)->shouldIgnoreMissing();
        $job->shouldReceive('resolveName')->andReturn(ImportCsv::class);

        event(new JobProcessing('database', $job));

        foreach (range(1, 25) as $_) {
            DashboardEpoch::bump(DashboardDomain::Customers);
        }

        Event::assertNotDispatched(DashboardDomainChanged::class);

        event(new JobProcessed('database', $job));

        Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
    });

    it('resumes signals when an import chunk fails and ignores unrelated jobs', function () {
        Event::fake([DashboardDomainChanged::class]);
        config(['panel.realtime.enabled' => true]);

        $other = Mockery::mock(Job::class)->shouldIgnoreMissing();
        $other->shouldReceive('resolveName')->andReturn('App\\Jobs\\Other');
        event(new JobProcessing('database', $other));
        DashboardEpoch::bump(DashboardDomain::Customers);
        Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);

        $import = Mockery::mock(Job::class)->shouldIgnoreMissing();
        $import->shouldReceive('resolveName')->andReturn(ImportCsv::class);
        event(new JobProcessing('database', $import));
        DashboardEpoch::bump(DashboardDomain::Licenses);
        event(new JobFailed('database', $import, new RuntimeException('x')));

        Event::assertDispatchedTimes(DashboardDomainChanged::class, 2);
    });
});

it('warms the dashboard cache every five minutes, aligned with the metric lifetimes', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'dashboard:warm'));

    expect($event->expression)->toBe('*/5 * * * *')
        ->and(max(config('panel.dashboard.cache_ttl')))->toBeLessThanOrEqual(300);
});
