<?php

use App\Models\Support\CsatResponse;
use App\Models\Support\DailyStat;
use App\Services\Support\Reports\DailyStatsAggregator;
use Carbon\CarbonImmutable;
use Tests\Feature\Support\Reports\ReportFixture;

beforeEach(function () {
    $this->fixture = ReportFixture::build();
    $this->aggregator = app(DailyStatsAggregator::class);
    $this->day = CarbonImmutable::parse(ReportFixture::DAY);
});

it('computes the day for all queues from the fixture', function () {
    $all = $this->aggregator->compute($this->day)[DailyStatsAggregator::ALL];

    expect($all)->toMatchArray([
        'created' => 3,
        'resolved' => 2,
        'reopened' => 1,
        'first_response_p50_seconds' => 1800,
        'first_response_p90_seconds' => 7200,
        'resolution_p50_seconds' => 10800,
        'sla_first_met' => 1,
        'sla_first_total' => 3,
        'sla_resolution_met' => 1,
        'sla_resolution_total' => 3,
        'csat_sum' => 8,
        'csat_count' => 2,
    ]);
});

it('splits the same day per queue', function () {
    $rows = $this->aggregator->compute($this->day);

    expect($rows[$this->fixture->queueA->getKey()])->toMatchArray(['created' => 2, 'resolved' => 2, 'reopened' => 1, 'sla_first_met' => 1, 'sla_first_total' => 2, 'csat_sum' => 5, 'csat_count' => 1])
        ->and($rows[$this->fixture->queueB->getKey()])->toMatchArray(['created' => 1, 'resolved' => 0, 'reopened' => 0, 'sla_first_met' => 0, 'sla_first_total' => 1, 'csat_sum' => 3, 'csat_count' => 1, 'first_response_p50_seconds' => null]);
});

it('never counts spam tickets', function () {
    $this->fixture->tickets['t4']->forceFill(['first_responded_at' => $this->day->setTime(13, 5), 'first_response_due_at' => $this->day->setTime(14, 0)])->save();

    $all = $this->aggregator->compute($this->day)[DailyStatsAggregator::ALL];

    // Spam talebin ilk yanıtı SLA içinde olsa da ne sayıma ne de SLA/yanıt süresi ölçümlerine girer.
    expect($all)->toMatchArray(['created' => 3, 'sla_first_met' => 1, 'sla_first_total' => 3, 'first_response_p50_seconds' => 1800]);
});

it('persists idempotently and keeps one row per queue and day', function () {
    expect($this->aggregator->aggregate($this->day, $this->day))->toBe(1);
    $first = DailyStat::query()->orderBy('id')->get()->map->only(['date', 'queue_id', 'created', 'resolved'])->all();

    $this->aggregator->aggregate($this->day, $this->day);

    expect(DailyStat::query()->count())->toBe(3)
        ->and(DailyStat::query()->orderBy('id')->get()->map->only(['date', 'queue_id', 'created', 'resolved'])->all())->toEqual($first)
        ->and(DailyStat::query()->whereNull('queue_id')->sole()->created)->toBe(3);
});

it('recomputes a day and drops stale queue rows when data changes', function () {
    $this->aggregator->aggregate($this->day, $this->day);
    $this->fixture->tickets['t3']->delete();
    CsatResponse::query()->where('queue_id', $this->fixture->queueB->getKey())->delete();

    $this->aggregator->aggregate($this->day, $this->day);

    expect(DailyStat::query()->where('queue_id', $this->fixture->queueB->getKey())->count())->toBe(0)
        ->and(DailyStat::query()->whereNull('queue_id')->sole()->created)->toBe(2);
});

it('writes an all-queues row even for an empty day', function () {
    $this->aggregator->aggregate($this->day->subDays(5), $this->day->subDays(5));

    $row = DailyStat::query()->sole();
    expect($row->queue_id)->toBeNull()->and($row->created)->toBe(0)->and($row->first_response_p50_seconds)->toBeNull();
});

it('runs from the console command for a date range', function () {
    $this->artisan('support:aggregate-stats', ['--from' => ReportFixture::DAY, '--to' => '2026-11-11'])->assertSuccessful();

    expect(DailyStat::query()->whereNull('queue_id')->count())->toBe(2);
});

it('recomputes a wider window with --settle so SLA targets that fell due later are counted', function () {
    config(['support.reports.settle_days' => 5]);
    $this->travelTo($this->day->addDays(3)->setTime(9, 0));

    $this->artisan('support:aggregate-stats', ['--settle' => true])->assertSuccessful();

    expect(DailyStat::query()->whereNull('queue_id')->whereDate('date', $this->day->toDateString())->exists())->toBeTrue();
});
