<?php

use App\Support\Dashboard\Cache\MetricResultStore;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricTrend;
use App\Support\Dashboard\MonitoringSnapshot;
use App\Support\Dashboard\Rows\CustomerRow;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;

it('round-trips every metric value shape through the cache codec', function () {
    $results = [
        MetricResult::unavailable(),
        MetricResult::empty(),
        MetricResult::value(0),
        MetricResult::value(['TRY' => new Money('1.0000', 'TRY')], MetricTrend::between('2', '1')),
        MetricResult::value([new CustomerRow('01ABC', 'Acme', 'organization', CarbonImmutable::parse('2026-01-01'))]),
        MetricResult::value(new MonitoringSnapshot(1, 1, 0, 0, 0, 0)),
        MetricResult::value(CarbonInterval::seconds(90_000)->cascade()),
    ];

    foreach ($results as $result) {
        $decoded = MetricResultStore::decode(MetricResultStore::encode($result));

        expect($decoded)->toBeInstanceOf(MetricResult::class)
            ->and($decoded->state)->toBe($result->state)
            ->and($decoded->value)->toEqual($result->value)
            ->and(str_contains(serialize($decoded), '__PHP_Incomplete_Class'))->toBeFalse();
    }
});

it('refuses payloads that would instantiate classes outside the allow-list', function () {
    $payload = serialize(new ArrayObject(['x' => 1]));

    expect(MetricResultStore::decode($payload))->toBeNull()
        ->and(MetricResultStore::decode(['not', 'a', 'string']))->toBeNull()
        ->and(MetricResultStore::decode('garbage'))->toBeNull();
});
