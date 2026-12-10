<?php

use App\Services\Ops\Health\Checks\ErrorRateCheck;
use App\Services\Ops\Health\ErrorRateCounter;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();
    config(['ops.logging.error_rate_warning' => 2, 'ops.logging.error_rate_critical' => 4]);
});

/** Günlük olayı üretir (gerçek kanala yazmadan sayaç dinleyicisini sürer). */
function logAt(string $level, int $times = 1): void
{
    for ($index = 0; $index < $times; $index++) {
        event(new MessageLogged($level, 'olay', []));
    }
}

it('counts only error-level log records', function () {
    logAt('info', 3);
    logAt('warning', 3);
    expect(app(ErrorRateCounter::class)->recent(5))->toBe(0);

    logAt('error');
    logAt('critical');
    logAt('emergency');

    expect(app(ErrorRateCounter::class)->recent(5))->toBe(3);
});

it('ignores records older than the window', function () {
    logAt('error', 3);
    $this->travel(6)->minutes();

    expect(app(ErrorRateCounter::class)->recent(5))->toBe(0);
});

it('turns into warning and critical at the configured thresholds', function () {
    expect(app(ErrorRateCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    logAt('error', 2);
    expect(app(ErrorRateCheck::class)->run()->status)->toBe(HealthStatus::Warning);

    logAt('error', 2);
    $result = app(ErrorRateCheck::class)->run();

    expect($result->status)->toBe(HealthStatus::Critical)
        ->and($result->messageCode)->toBe('spike')
        ->and($result->metrics['errors_5m'])->toBe(4);
});

it('is part of the health run with a translated label', function () {
    $results = app(HealthRunner::class)->run();

    expect($results->keys()->all())->toContain('error_rate')
        ->and(HealthCheckKey::ErrorRate->label())->not->toStartWith('ops_panel.');
});

it('never lets a failing counter break logging', function () {
    Cache::shouldReceive('add')->atLeast()->once()->andThrow(new RuntimeException('cache down'));

    expect(fn () => logAt('error'))->not->toThrow(RuntimeException::class);
});
