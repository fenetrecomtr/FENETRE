<?php

use App\Events\Dashboard\DashboardDomainChanged;
use App\Jobs\Dashboard\FlushDashboardSignal;
use App\Support\Dashboard\Cache\DashboardEpoch;
use App\Support\Dashboard\DashboardDomain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    DashboardEpoch::reset();
    Cache::flush();
    config(['panel.realtime.enabled' => true]);
});

afterEach(fn () => DashboardEpoch::reset());

it('broadcasts only after the surrounding transaction has committed', function () {
    Event::fake([DashboardDomainChanged::class]);

    DB::transaction(function () {
        DashboardEpoch::bump(DashboardDomain::Payments);

        // İşlem içinde istemci henüz kesinleşmemiş veriyi okurdu: sinyal bu noktada çıkmamalıdır.
        Event::assertNotDispatched(DashboardDomainChanged::class);
    });

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
});

it('never broadcasts for a transaction that is rolled back', function () {
    Event::fake([DashboardDomainChanged::class]);

    try {
        DB::transaction(function () {
            DashboardEpoch::bump(DashboardDomain::Payments);

            throw new RuntimeException('geri alinacak');
        });
    } catch (RuntimeException) {
        // beklenen
    }

    Event::assertNotDispatched(DashboardDomainChanged::class);
});

it('keeps the last change inside the coalescing window as a pending trailing signal', function () {
    Event::fake([DashboardDomainChanged::class]);
    Queue::fake();

    DashboardEpoch::bump(DashboardDomain::Customers);
    $last = DashboardEpoch::bump(DashboardDomain::Customers);
    DashboardEpoch::bump(DashboardDomain::Customers);

    // Pencerede yalnız ilk sinyal çıkar; sonrakiler tek bir izleyen yayına bırakılır.
    Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
    Queue::assertPushed(FlushDashboardSignal::class, 1);

    // Pencere bitince izleyen yayın EN SON çağ ile çıkar (son değişiklik yutulmaz).
    Cache::forget('dashboard:signal:customers');
    (new FlushDashboardSignal('customers'))->handle();

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 2);
    Event::assertDispatched(DashboardDomainChanged::class, fn (DashboardDomainChanged $event): bool => $event->epoch === $last + 1);
});

it('does not emit a trailing signal while the window is still open', function () {
    Event::fake([DashboardDomainChanged::class]);
    Queue::fake();

    DashboardEpoch::bump(DashboardDomain::Customers);
    DashboardEpoch::bump(DashboardDomain::Customers);
    (new FlushDashboardSignal('customers'))->handle();

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
});

it('does nothing when no signal is pending or the domain is unknown', function () {
    Event::fake([DashboardDomainChanged::class]);

    (new FlushDashboardSignal('customers'))->handle();
    (new FlushDashboardSignal('unknown'))->handle();

    Event::assertNotDispatched(DashboardDomainChanged::class);
});

it('runs a bulk callback without per-change signals and emits one at the end', function () {
    Event::fake([DashboardDomainChanged::class]);

    DashboardEpoch::withoutSignals(function () {
        foreach (range(1, 10) as $_) {
            DashboardEpoch::bump(DashboardDomain::Customers);
        }

        Event::assertNotDispatched(DashboardDomainChanged::class);
    });

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 1);
});

it('resumes signals even when the bulk callback throws', function () {
    Event::fake([DashboardDomainChanged::class]);

    try {
        DashboardEpoch::withoutSignals(function () {
            DashboardEpoch::bump(DashboardDomain::Licenses);

            throw new RuntimeException('toplu hata');
        });
    } catch (RuntimeException) {
        // beklenen
    }

    DashboardEpoch::bump(DashboardDomain::Payments);

    Event::assertDispatchedTimes(DashboardDomainChanged::class, 2);
});
