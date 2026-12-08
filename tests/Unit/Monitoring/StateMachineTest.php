<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome as P;
use App\Enums\Monitoring\StateReason;
use App\Services\Monitoring\Core\StateMachine;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\Thresholds;
use Tests\Unit\Monitoring\MonitoringFixtures as F;

/*
| Durum makinesi: tüm geçişler tablo tabanlı. Her satır bir gözlem dizisi ve son altta yatan sağlıktır.
| Varsayılan eşikler: 3 hata -> kapalı, 2 başarı -> açık, 3 ardışık yavaş -> yavaşlayan, 10'da 2 hata -> yavaşlayan.
*/

dataset('health transitions', [
    'first ok starts healthy' => [[P::Ok], HealthState::Up],
    'first slow still healthy' => [[P::Slow], HealthState::Up],
    'first failure keeps pending' => [[P::Fail], null],
    'two failures keep pending' => [[P::Fail, P::Fail], null],
    'three failures go down' => [[P::Fail, P::Fail, P::Fail], HealthState::Down],
    'single failure keeps up' => [[P::Ok, P::Fail], HealthState::Up],
    'two failures in window degrade' => [[P::Ok, P::Fail, P::Fail], HealthState::Degraded],
    'three consecutive failures go down' => [[P::Ok, P::Fail, P::Fail, P::Fail], HealthState::Down],
    'failure then success then failure' => [[P::Ok, P::Fail, P::Ok, P::Fail], HealthState::Degraded],
    'two slow keep up' => [[P::Ok, P::Slow, P::Slow], HealthState::Up],
    'three slow degrade' => [[P::Ok, P::Slow, P::Slow, P::Slow], HealthState::Degraded],
    'ok between slow resets the slow streak' => [[P::Slow, P::Slow, P::Ok, P::Slow, P::Slow], HealthState::Up],
    'one success after down is not enough' => [[P::Fail, P::Fail, P::Fail, P::Ok], HealthState::Down],
    'two successes after down recover' => [[P::Fail, P::Fail, P::Fail, P::Ok, P::Ok], HealthState::Up],
    'failure between recovery successes restarts' => [[P::Fail, P::Fail, P::Fail, P::Ok, P::Fail, P::Ok], HealthState::Down],
    'recovery with slow responses lands degraded' => [[P::Fail, P::Fail, P::Fail, P::Slow, P::Slow], HealthState::Degraded],
    'degraded stays with two good results' => [[P::Ok, P::Slow, P::Slow, P::Slow, P::Ok, P::Ok], HealthState::Degraded],
    'degraded recovers after three good results' => [[P::Ok, P::Slow, P::Slow, P::Slow, P::Ok, P::Ok, P::Ok], HealthState::Up],
    'degraded goes down on three failures' => [[P::Ok, P::Slow, P::Slow, P::Slow, P::Fail, P::Fail, P::Fail], HealthState::Down],
]);

it('derives the underlying health from the observation sequence', function (array $steps, ?HealthState $expected): void {
    expect(F::health($steps))->toBe($expected);
})->with('health transitions');

it('does not recover from degraded while intermittent failures are still in the window', function (): void {
    // Hata penceresi (son 10 sonuç) temizlenmeden üç başarı yetmez.
    $steps = [P::Ok, P::Fail, P::Fail, P::Ok, P::Ok, P::Ok];

    expect(F::health($steps))->toBe(HealthState::Degraded);

    $steps = [...$steps, P::Ok, P::Ok, P::Ok, P::Ok, P::Ok, P::Ok, P::Ok];

    expect(F::health($steps))->toBe(HealthState::Up);
});

it('requires latency below 80 percent of the threshold to leave degraded', function (): void {
    $degrade = [P::Ok, P::Slow, P::Slow, P::Slow, P::Ok, P::Ok];

    // Eşik 2000 ms: %80 = 1600 ms. 1700 ms hâlâ yüksek, 1500 ms yeterli.
    expect(F::health([...$degrade, F::observation(P::Ok, 1700)]))->toBe(HealthState::Degraded)
        ->and(F::health([...$degrade, F::observation(P::Ok, 1500)]))->toBe(HealthState::Up);
});

it('counts consecutive failures and resets them on success', function (): void {
    [$transition] = F::simulate([P::Ok, P::Fail, P::Fail]);

    expect($transition->consecutiveFailures)->toBe(2)->and($transition->consecutiveSuccesses)->toBe(0);

    [$transition] = F::simulate([P::Ok, P::Fail, P::Fail, P::Ok]);

    expect($transition->consecutiveFailures)->toBe(0)->and($transition->consecutiveSuccesses)->toBe(1);
});

it('reports a change only when the underlying health differs', function (): void {
    [$unchanged] = F::simulate([P::Ok, P::Ok]);
    [$changed] = F::simulate([P::Ok, P::Ok, P::Fail, P::Fail, P::Fail]);

    // Son geçiş: ikinci hatadan beri yavaşlayan olan izleyici üçüncü hatada kapanır.
    expect($unchanged->changed())->toBeFalse()->and($changed->changed())->toBeTrue()
        ->and($changed->from)->toBe(HealthState::Degraded)->and($changed->to)->toBe(HealthState::Down);
});

it('maps the failure code to the down reason', function (ProbeFailure $failure, StateReason $reason): void {
    $failing = fn () => F::observation(P::Fail, failure: $failure);

    [$transition] = F::simulate([$failing(), $failing(), $failing()]);

    expect($transition->to)->toBe(HealthState::Down)->and($transition->reason)->toBe($reason);
})->with(fn (): array => [
    'dns' => [ProbeFailure::Dns, StateReason::DnsFailed],
    'connect' => [ProbeFailure::Connect, StateReason::ConnectionFailed],
    'timeout' => [ProbeFailure::Timeout, StateReason::Timeout],
    'tls' => [ProbeFailure::Tls, StateReason::TlsError],
    'http status' => [ProbeFailure::HttpStatus, StateReason::HttpError],
    'keyword' => [ProbeFailure::Keyword, StateReason::KeywordMissing],
    'redirect' => [ProbeFailure::Redirect, StateReason::RedirectBlocked],
    'blocked target' => [ProbeFailure::BlockedTarget, StateReason::BlockedTarget],
]);

it('ignores observations taken during maintenance or flagged as ignored', function (array $flags): void {
    [, $before] = F::simulate([P::Ok, P::Fail]);

    $transition = (new StateMachine)->apply(
        $before,
        F::observation(P::Fail, ...$flags),
        new Thresholds,
    );

    expect($transition->counted)->toBeFalse()
        ->and($transition->changed())->toBeFalse()
        ->and($transition->consecutiveFailures)->toBe($before->consecutiveFailures);
})->with([
    'maintenance' => [['inMaintenance' => true]],
    'global outage brake' => [['ignored' => true]],
]);

it('degrades when the certificate expires within the degraded window', function (): void {
    $soon = F::now()->addDays(2);
    $later = F::now()->addDays(10);

    [$degraded] = F::simulate([F::observation(P::Ok, tlsExpiresAt: $soon)]);
    [$healthy] = F::simulate([F::observation(P::Ok, tlsExpiresAt: $later)]);

    expect($degraded->to)->toBe(HealthState::Degraded)->and($degraded->reason)->toBe(StateReason::TlsExpiring)
        ->and($healthy->to)->toBe(HealthState::Up);
});

it('honors custom failure and success thresholds', function (): void {
    $thresholds = new Thresholds(downAfterFailures: 1, upAfterSuccesses: 3);

    expect(F::health([P::Ok, P::Fail], $thresholds))->toBe(HealthState::Down)
        ->and(F::health([P::Ok, P::Fail, P::Ok, P::Ok], $thresholds))->toBe(HealthState::Down)
        ->and(F::health([P::Ok, P::Fail, P::Ok, P::Ok, P::Ok], $thresholds))->toBe(HealthState::Up);
});

it('treats a snapshot without health as awaiting the first check', function (): void {
    $transition = (new StateMachine)->apply(
        new MonitorSnapshot,
        F::observation(P::Fail),
        new Thresholds,
    );

    expect($transition->to)->toBeNull()->and($transition->reason)->toBe(StateReason::AwaitingFirstCheck);
});
