<?php

use App\Enums\Monitoring\ProbeOutcome;
use App\Services\Monitoring\Core\FlapDetector;
use App\Support\Monitoring\Thresholds;

/*
| Dalgalanma dedektörü: Nagios algoritması. 21 sonuçta ağırlıklar 57 + 2k (k = 0..19): toplam 1520,
| en yeni geçiş 95, en eski geçiş 57.
*/

it('scores a steady series as zero', function (): void {
    expect((new FlapDetector)->percent(array_fill(0, 21, 0)))->toBe(0)
        ->and((new FlapDetector)->percent(array_fill(0, 21, 1)))->toBe(0);
});

it('scores a fully alternating series as one hundred', function (): void {
    $series = array_map(fn (int $i): int => $i % 2, range(0, 20));

    expect((new FlapDetector)->percent($series))->toBe(100);
});

it('weights recent changes more than old ones', function (): void {
    $detector = new FlapDetector;
    $newestOnly = [...array_fill(0, 20, 0), 1];
    $oldestOnly = [0, ...array_fill(0, 20, 1)];

    expect($detector->percent($newestOnly))->toBe(6)   // 100 * 95 / 1520
        ->and($detector->percent($oldestOnly))->toBe(3) // 100 * 57 / 1520
        ->and($detector->percent($newestOnly))->toBeGreaterThan($detector->percent($oldestOnly));
});

it('applies hysteresis between the start and stop thresholds', function (int $percent, bool $was, bool $expected, bool $started, bool $ended): void {
    $result = (new FlapDetector)->decide($percent, $was, new Thresholds);

    expect($result->isFlapping)->toBe($expected)
        ->and($result->started)->toBe($started)
        ->and($result->ended)->toBe($ended);
})->with(fn (): array => [
    'below start does not begin' => [46, false, false, false, false],
    'at start begins' => [50, false, true, true, false],
    'above start begins' => [52, false, true, true, false],
    'between thresholds keeps flapping' => [30, true, true, false, false],
    'at stop ends' => [25, true, false, false, true],
    'below stop ends' => [24, true, false, false, true],
    'between thresholds stays calm' => [30, false, false, false, false],
]);

it('does not evaluate fewer results than the minimum', function (): void {
    $result = (new FlapDetector)->evaluate([0, 1, 0, 1, 0, 1, 0, 1, 0], false, new Thresholds);

    expect($result->evaluated)->toBeFalse()->and($result->isFlapping)->toBeFalse();
});

it('keeps the previous flapping state when there are too few results', function (): void {
    $result = (new FlapDetector)->evaluate([0, 1, 0], true, new Thresholds);

    expect($result->evaluated)->toBeFalse()->and($result->isFlapping)->toBeTrue();
});

it('looks only at the most recent window', function (): void {
    $alternating = array_map(fn (int $i): int => $i % 2, range(0, 20));
    $older = array_fill(0, 30, 0);

    $result = (new FlapDetector)->evaluate([...$older, ...$alternating], false, new Thresholds);

    expect($result->percent)->toBe(100)->and($result->started)->toBeTrue();
});

it('starts and ends flapping through a realistic series', function (): void {
    $detector = new FlapDetector;
    $thresholds = new Thresholds;

    $flappy = $detector->series(array_map(fn (int $i): ProbeOutcome => $i % 2 === 0 ? ProbeOutcome::Ok : ProbeOutcome::Fail, range(0, 20)));
    $started = $detector->evaluate($flappy, false, $thresholds);

    $calm = [...$flappy, ...array_fill(0, 21, 0)];
    $ended = $detector->evaluate($calm, true, $thresholds);

    expect($started->started)->toBeTrue()->and($ended->ended)->toBeTrue()->and($ended->percent)->toBe(0);
});

it('treats slow results as successes in the series', function (): void {
    expect((new FlapDetector)->series([ProbeOutcome::Ok, ProbeOutcome::Slow, ProbeOutcome::Fail]))->toBe([0, 0, 1]);
});
