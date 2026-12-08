<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\RollupGranularity;
use App\Enums\Monitoring\UptimePeriod;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Services\Monitoring\Rollup\RollupService;
use App\Services\Monitoring\Rollup\UptimeReader;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->hour = CarbonImmutable::parse('2026-12-02 10:00:00', config('app.timezone'));
    $this->monitor = InstallationMonitor::factory()->create();
    $this->service = app(RollupService::class);
});

/** Bir saate dakikada bir sonuç ekler: [sonuç, gecikme] çiftleri. */
function seedResults(InstallationMonitor $monitor, CarbonImmutable $hour, array $results): void
{
    foreach ($results as $minute => [$kind, $latency]) {
        $factory = ProbeResult::factory()->state([
            'monitor_id' => $monitor->id,
            'checked_at' => $hour->addMinutes($minute),
            'latency_ms' => $latency,
        ]);

        match ($kind) {
            'slow' => $factory->slow()->state(['latency_ms' => $latency])->create(),
            'fail' => $factory->failed(ProbeFailure::Timeout)->create(),
            'maintenance' => $factory->inMaintenance()->create(),
            default => $factory->create(),
        };
    }
}

it('rolls an hour into counts and latency statistics', function (): void {
    seedResults($this->monitor, $this->hour, [
        ['ok', 100], ['ok', 200], ['ok', 300], ['slow', 3000], ['fail', null], ['maintenance', 150],
    ]);

    expect($this->service->rollHour($this->hour->addMinutes(17)))->toBe(1);

    $rollup = Rollup::query()->firstOrFail();

    expect($rollup->granularity)->toBe(RollupGranularity::Hour)
        ->and($rollup->bucket_start->toDateTimeString())->toBe('2026-12-02 10:00:00')
        ->and($rollup->total_count)->toBe(6)
        ->and($rollup->ok_count)->toBe(3)
        ->and($rollup->slow_count)->toBe(1)
        ->and($rollup->failed_count)->toBe(1)
        ->and($rollup->maintenance_count)->toBe(1)
        ->and($rollup->latency_count)->toBe(4)
        ->and((int) $rollup->latency_sum_ms)->toBe(3600)
        ->and($rollup->latency_min_ms)->toBe(100)
        ->and($rollup->latency_max_ms)->toBe(3000)
        ->and($rollup->latency_p95_ms)->toBe(3000);
});

it('computes a nearest-rank p95', function (): void {
    seedResults($this->monitor, $this->hour, array_map(fn (int $i): array => ['ok', $i * 10], range(1, 20)));

    $this->service->rollHour($this->hour);

    // 20 değerde p95 = 19. sıradaki değer (ceil(0.95 * 20) = 19).
    expect(Rollup::query()->firstOrFail()->latency_p95_ms)->toBe(190);
});

it('is idempotent when the same hour is rolled again', function (): void {
    seedResults($this->monitor, $this->hour, [['ok', 100], ['fail', null]]);

    $this->service->rollHour($this->hour);
    seedResults($this->monitor, $this->hour->addMinutes(30), [['ok', 100]]);
    $this->service->rollHour($this->hour);

    expect(Rollup::query()->count())->toBe(1)
        ->and(Rollup::query()->firstOrFail()->total_count)->toBe(3);
});

it('keeps monitors separate and ignores results of other hours', function (): void {
    $other = InstallationMonitor::factory()->create();
    seedResults($this->monitor, $this->hour, [['ok', 100]]);
    seedResults($other, $this->hour, [['fail', null], ['fail', null]]);
    seedResults($this->monitor, $this->hour->addHour(), [['ok', 100]]);

    $this->service->rollHour($this->hour);

    $mine = Rollup::query()->where('monitor_id', $this->monitor->id)->firstOrFail();
    $theirs = Rollup::query()->where('monitor_id', $other->id)->firstOrFail();

    expect($mine->total_count)->toBe(1)->and($theirs->failed_count)->toBe(2);
});

it('rolls hourly rollups into a day with the highest hourly p95', function (): void {
    $day = $this->hour->startOfDay();
    seedResults($this->monitor, $day->addHours(1), [['ok', 100], ['ok', 200]]);
    seedResults($this->monitor, $day->addHours(5), [['slow', 4000], ['fail', null]]);
    seedResults($this->monitor, $day->addHours(23), [['maintenance', 100]]);

    foreach ([1, 5, 23] as $offset) {
        $this->service->rollHour($day->addHours($offset));
    }

    expect($this->service->rollDay($day))->toBe(1);

    $rollup = Rollup::query()->where('granularity', RollupGranularity::Day)->firstOrFail();

    expect($rollup->bucket_start->toDateTimeString())->toBe('2026-12-02 00:00:00')
        ->and($rollup->total_count)->toBe(5)
        ->and($rollup->ok_count)->toBe(2)
        ->and($rollup->slow_count)->toBe(1)
        ->and($rollup->failed_count)->toBe(1)
        ->and($rollup->maintenance_count)->toBe(1)
        ->and($rollup->latency_min_ms)->toBe(100)
        ->and($rollup->latency_max_ms)->toBe(4000)
        ->and($rollup->latency_p95_ms)->toBe(4000)
        ->and($rollup->latency_count)->toBe(3);
});

it('backfills hours and completed days over a range', function (): void {
    seedResults($this->monitor, $this->hour, [['ok', 100]]);

    $written = $this->service->backfill($this->hour->startOfDay(), $this->hour->startOfDay()->addDay());

    expect(Rollup::query()->where('granularity', RollupGranularity::Hour)->count())->toBe(1)
        ->and(Rollup::query()->where('granularity', RollupGranularity::Day)->count())->toBe(1)
        ->and($written)->toBe(2);
});

it('calculates uptime from rollups plus the not yet rolled tail', function (): void {
    $now = CarbonImmutable::parse('2026-12-03 12:30:00', config('app.timezone'));
    $monitor = $this->monitor;

    // Dün 10:00 saatinde 10 sonuç (9 ok + 1 hata), özetlenmiş; bu saatte 2 ok henüz özetlenmemiş.
    seedResults($monitor, $this->hour, [...array_fill(0, 9, ['ok', 100]), ['fail', null]]);
    $this->service->rollHour($this->hour);
    seedResults($monitor, $now->startOfHour(), [['ok', 100], ['ok', 100]]);

    $report = app(UptimeReader::class)->forMonitor($monitor, UptimePeriod::Week, $now);

    expect($report->counted)->toBe(12)->and($report->percentage)->toBe('91.666');
});

it('reads a whole period from raw results when nothing has been rolled up yet', function (): void {
    $now = CarbonImmutable::parse('2026-12-03 12:30:00', config('app.timezone'));
    seedResults($this->monitor, $now->subHours(2)->startOfHour(), [['ok', 100], ['fail', null], ['maintenance', 100]]);

    $report = app(UptimeReader::class)->forMonitor($this->monitor, UptimePeriod::Day, $now);

    expect($report->counted)->toBe(2)->and($report->percentage)->toBe('50.000')->and($report->insufficientData)->toBeTrue();
});

it('uses daily rollups for complete days and hourly rollups for the edges', function (): void {
    $now = CarbonImmutable::parse('2026-12-03 12:30:00', config('app.timezone'));
    $day = CarbonImmutable::parse('2026-12-01 00:00:00', config('app.timezone'));

    // 1 Aralık günü (günlük özet): 100 sonuç, 99 ok + 1 hata. 2 Aralık 10:00 (saatlik): 10 ok.
    Rollup::factory()->create([
        'monitor_id' => $this->monitor->id, 'granularity' => RollupGranularity::Day, 'bucket_start' => $day,
        'total_count' => 100, 'ok_count' => 99, 'slow_count' => 0, 'failed_count' => 1, 'maintenance_count' => 0,
    ]);
    Rollup::factory()->create([
        'monitor_id' => $this->monitor->id, 'granularity' => RollupGranularity::Hour, 'bucket_start' => $this->hour,
        'total_count' => 10, 'ok_count' => 10, 'slow_count' => 0, 'failed_count' => 0, 'maintenance_count' => 0,
    ]);
    // Günlük özetin en son günü 1 Aralık: sonraki günler saatlikten okunur. 2 Aralık'ın saatlik özeti de buradadır.

    $reader = app(UptimeReader::class);
    $report = $reader->between($this->monitor, $day, $now->startOfHour());

    expect($report->counted)->toBe(110)->and($report->percentage)->toBe('99.090');
});
