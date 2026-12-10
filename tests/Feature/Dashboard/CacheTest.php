<?php

use App\Events\Dashboard\DashboardDomainChanged;
use App\Models\Customer;
use App\Models\License;
use App\Support\Dashboard\Cache\DashboardEpoch;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricState;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

/** `RemembersMetric` davranışını doğrudan sınamak için küçük kaynak. */
function dashProbeSource(): object
{
    return new class
    {
        use RemembersMetric;

        public int $computations = 0;

        public function read(DashboardDomain $domain, Closure $compute, int $ttl = 60): MetricResult
        {
            return $this->remember($domain, 'probe', null, $ttl, function () use ($compute): MetricResult {
                $this->computations++;

                return $compute();
            });
        }
    };
}

beforeEach(fn () => DashboardEpoch::reset());

it('computes once per epoch and serves the cached value afterwards', function () {
    $source = dashProbeSource();

    $first = $source->read(DashboardDomain::Customers, fn () => MetricResult::value(5));
    $second = $source->read(DashboardDomain::Customers, fn () => MetricResult::value(99));

    expect($first->value)->toBe(5)
        ->and($second->value)->toBe(5)
        ->and($source->computations)->toBe(1);
});

it('recomputes when the domain epoch is bumped and leaves other domains untouched', function () {
    $source = dashProbeSource();
    $source->read(DashboardDomain::Customers, fn () => MetricResult::value(1));
    $source->read(DashboardDomain::Support, fn () => MetricResult::value(1));

    DashboardEpoch::bump(DashboardDomain::Customers);

    $source->read(DashboardDomain::Customers, fn () => MetricResult::value(2));
    $source->read(DashboardDomain::Support, fn () => MetricResult::value(2));

    expect($source->computations)->toBe(3)
        ->and(DashboardEpoch::current(DashboardDomain::Customers))->toBe(2)
        ->and(DashboardEpoch::current(DashboardDomain::Support))->toBe(1);
});

it('recomputes after the TTL elapses', function () {
    $source = dashProbeSource();
    $source->read(DashboardDomain::Licenses, fn () => MetricResult::value(1), ttl: 10);

    $this->travel(11)->seconds();
    $source->read(DashboardDomain::Licenses, fn () => MetricResult::value(2), ttl: 10);

    expect($source->computations)->toBe(2);
});

it('reports a failing computation, answers unavailable and never caches the failure', function () {
    $source = dashProbeSource();
    $handler = $this->app->make(ExceptionHandler::class);
    $reported = 0;
    $handler->reportable(function (Throwable $e) use (&$reported) {
        $reported++;

        return false;
    });

    $failed = $source->read(DashboardDomain::Payments, fn () => throw new RuntimeException('boom'));
    $recovered = $source->read(DashboardDomain::Payments, fn () => MetricResult::value(0));

    expect($failed->state)->toBe(MetricState::Unavailable)
        ->and($reported)->toBe(1)
        ->and($recovered->state)->toBe(MetricState::Value)
        ->and($recovered->value)->toBe(0);
});

it('does not recompute while another worker holds the computation lock and serves the stale copy', function () {
    $source = dashProbeSource();
    $source->read(DashboardDomain::Monitoring, fn () => MetricResult::value(7), ttl: 5);

    // Taze kopya düşer, bayat kopya kalır (süre sonu simülasyonu; dondurulmuş saat kilit beklemesini sonsuz yapardı).
    $key = 'dashboard:monitoring:probe:'.DashboardEpoch::current(DashboardDomain::Monitoring).':-';
    $staleKey = 'dashboard:monitoring:probe:stale:-';
    expect(Cache::has($key))->toBeTrue();
    Cache::forget($key);
    expect(Cache::has($key))->toBeFalse()->and(Cache::has($staleKey))->toBeTrue();
    $lock = Cache::lock('lock:'.$key, 30);
    expect($lock->get())->toBeTrue();

    $stale = $source->read(DashboardDomain::Monitoring, fn () => MetricResult::value(8), ttl: 5);
    $lock->release();

    expect($stale->value)->toBe(7)
        ->and($source->computations)->toBe(1);
});

it('bumps the epoch when a mapped model is saved and when it is deleted', function () {
    $before = DashboardEpoch::current(DashboardDomain::Licenses);

    $license = License::factory()->create();
    $afterCreate = DashboardEpoch::current(DashboardDomain::Licenses);
    $license->delete();

    expect($afterCreate)->toBeGreaterThan($before)
        ->and(DashboardEpoch::current(DashboardDomain::Licenses))->toBeGreaterThan($afterCreate);
});

it('ignores noisy bookkeeping columns such as license check timestamps', function () {
    $license = License::factory()->create();
    $epoch = DashboardEpoch::current(DashboardDomain::Licenses);

    $license->update(['last_check_at' => now(), 'last_check_verdict' => 'valid']);

    expect(DashboardEpoch::current(DashboardDomain::Licenses))->toBe($epoch);

    $license->update(['notes' => 'meaningful change']);

    expect(DashboardEpoch::current(DashboardDomain::Licenses))->toBeGreaterThan($epoch);
});

it('does not touch unrelated domains when customers change', function () {
    $licenses = DashboardEpoch::current(DashboardDomain::Licenses);

    Customer::query()->create(['type' => 'organization', 'name' => 'Acme', 'locale' => 'tr']);

    expect(DashboardEpoch::current(DashboardDomain::Customers))->toBeGreaterThan(1)
        ->and(DashboardEpoch::current(DashboardDomain::Licenses))->toBe($licenses);
});

it('broadcasts only domain, epoch and kind, and only when realtime is enabled', function () {
    Event::fake([DashboardDomainChanged::class]);

    config(['panel.realtime.enabled' => false]);
    DashboardEpoch::bump(DashboardDomain::Support);
    Event::assertNotDispatched(DashboardDomainChanged::class);

    config(['panel.realtime.enabled' => true]);
    $epoch = DashboardEpoch::bump(DashboardDomain::Monitoring, 'alert');

    Event::assertDispatched(DashboardDomainChanged::class, function (DashboardDomainChanged $event) use ($epoch): bool {
        return $event->broadcastWith() === ['domain' => 'monitoring', 'epoch' => $epoch, 'kind' => 'alert']
            && $event->broadcastAs() === 'dashboard.changed'
            && $event->broadcastOn()[0]->name === 'private-panel.monitoring';
    });
});

it('coalesces signals of the same domain within one second', function () {
    Event::fake([DashboardDomainChanged::class]);
    config(['panel.realtime.enabled' => true]);

    foreach (range(1, 100) as $_) {
        DashboardEpoch::bump(DashboardDomain::Customers);
    }

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
    expect(DashboardEpoch::current(DashboardDomain::Customers))->toBe(101);
});

it('sends a single signal per domain for a paused bulk operation', function () {
    Event::fake([DashboardDomainChanged::class]);
    config(['panel.realtime.enabled' => true]);

    DashboardEpoch::pause();
    foreach (range(1, 20) as $_) {
        DashboardEpoch::bump(DashboardDomain::Customers);
        DashboardEpoch::bump(DashboardDomain::Licenses);
    }
    Event::assertNotDispatched(DashboardDomainChanged::class);

    DashboardEpoch::resume();

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 2);
});

it('swallows a broadcast failure so the panel keeps working', function () {
    config(['panel.realtime.enabled' => true]);
    Event::listen(DashboardDomainChanged::class, fn () => throw new RuntimeException('reverb is down'));

    $epoch = DashboardEpoch::bump(DashboardDomain::Customers);

    expect($epoch)->toBeGreaterThan(1);
});

it('works on the database cache driver that has no tag support', function () {
    config(['cache.default' => 'database']);
    Cache::forgetDriver('database');
    $source = dashProbeSource();

    $source->read(DashboardDomain::Customers, fn () => MetricResult::value(3));
    DashboardEpoch::bump(DashboardDomain::Customers);
    $again = $source->read(DashboardDomain::Customers, fn () => MetricResult::value(4));

    expect($again->value)->toBe(4)
        ->and(Cache::getStore())->toBeInstanceOf(DatabaseStore::class);
});
