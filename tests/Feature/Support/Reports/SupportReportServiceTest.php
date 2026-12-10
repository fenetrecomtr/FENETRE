<?php

use App\Models\Support\DailyStat;
use App\Services\Support\Reports\DailyStatsAggregator;
use App\Services\Support\Reports\ReportFilter;
use App\Services\Support\Reports\SupportReportService;
use Carbon\CarbonImmutable;
use Tests\Feature\Support\Reports\ReportFixture;

beforeEach(function () {
    $this->fixture = ReportFixture::build();
    $this->day = CarbonImmutable::parse(ReportFixture::DAY);
    $this->filter = new ReportFilter($this->day, $this->day);
});

function expectFixtureOverview(array $overview): void
{
    expect($overview)->toMatchArray([
        'created' => 3,
        'resolved' => 2,
        'reopened' => 1,
        'open_now' => 1,
        'first_response_p50' => 1800,
        'first_response_p90' => 7200,
        'resolution_p50' => 10800,
        'resolution_p90' => 86400,
        'sla_first_met' => 1,
        'sla_first_total' => 3,
        'sla_first_percent' => 33,
        'sla_resolution_met' => 1,
        'sla_resolution_total' => 3,
        'sla_resolution_percent' => 33,
        'csat_average' => 4.0,
        'csat_count' => 2,
    ]);
}

it('reports correct numbers before any summary row exists (live computation)', function () {
    expect(DailyStat::query()->count())->toBe(0);

    expectFixtureOverview(app(SupportReportService::class)->overview($this->filter));
});

it('reports the same numbers from the stored summary table', function () {
    app(DailyStatsAggregator::class)->aggregate($this->day, $this->day);

    expectFixtureOverview(app(SupportReportService::class)->overview($this->filter));
});

it('trusts stored rows for past days', function () {
    app(DailyStatsAggregator::class)->aggregate($this->day, $this->day);
    DailyStat::query()->whereNull('queue_id')->update(['created' => 99]);

    expect(app(SupportReportService::class)->overview($this->filter)['created'])->toBe(99);
});

it('filters the overview by queue', function () {
    $service = app(SupportReportService::class);
    $a = $service->overview(new ReportFilter($this->day, $this->day, $this->fixture->queueA->getKey()));
    $b = $service->overview(new ReportFilter($this->day, $this->day, $this->fixture->queueB->getKey()));

    expect($a)->toMatchArray(['created' => 2, 'resolved' => 2, 'sla_first_percent' => 50, 'csat_average' => 5.0, 'open_now' => 0])
        ->and($b)->toMatchArray(['created' => 1, 'resolved' => 0, 'sla_first_percent' => 0, 'csat_average' => 3.0, 'open_now' => 1, 'first_response_p50' => null]);
});

it('builds a zero-filled daily volume series over a range', function () {
    $series = app(SupportReportService::class)->volumeSeries(new ReportFilter($this->day->subDay(), $this->day->addDay()));

    expect($series)->toBe([
        ['date' => '2026-11-09', 'created' => 1, 'resolved' => 0],
        ['date' => '2026-11-10', 'created' => 3, 'resolved' => 2],
        ['date' => '2026-11-11', 'created' => 0, 'resolved' => 1],
    ]);
});

it('returns the 1-5 satisfaction distribution', function () {
    expect(app(SupportReportService::class)->csatDistribution($this->filter))->toBe([1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 1]);
});

it('breaks created tickets down by queue, category, channel and tag', function () {
    $service = app(SupportReportService::class);
    $queueA = (string) $this->fixture->queueA->name;
    $queueB = (string) $this->fixture->queueB->name;

    expect($service->breakdown($this->filter, 'queue'))->toBe([['label' => $queueA, 'count' => 2], ['label' => $queueB, 'count' => 1]])
        ->and($service->breakdown($this->filter, 'category'))->toBe([['label' => __('support_portal.reports.charts.uncategorized'), 'count' => 2], ['label' => 'Lisans', 'count' => 1]])
        ->and(collect($service->breakdown($this->filter, 'channel'))->sum('count'))->toBe(3)
        ->and($service->breakdown($this->filter, 'tag'))->toBe([]);
});

it('reports per-agent workload, first response and satisfaction', function () {
    $rows = app(SupportReportService::class)->agents($this->filter);

    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toMatchArray([
            'agent' => $this->fixture->agent->name,
            'resolved' => 2,
            'first_response_avg' => 2700,
            'reopen_percent' => 50,
            'csat_average' => 5.0,
            'open_load' => 0,
        ]);
});

it('ignores spam tickets everywhere', function () {
    $queues = app(SupportReportService::class)->breakdown($this->filter, 'queue');

    // Kuyruk A'daki spam talep sayılsaydı toplam 4 olurdu.
    expect($queues)->toHaveCount(2)
        ->and(array_sum(array_column($queues, 'count')))->toBe(3)
        ->and(app(SupportReportService::class)->overview($this->filter)['created'])->toBe(3);
});

it('caps absurdly long ranges', function () {
    $filter = new ReportFilter($this->day->subYears(10), $this->day);

    expect(count($filter->days()))->toBeLessThanOrEqual(ReportFilter::MAX_DAYS + 1);
});

it('swaps reversed date ranges', function () {
    $filter = new ReportFilter($this->day->addDays(2), $this->day);

    expect($filter->from->toDateString())->toBe(ReportFixture::DAY)->and($filter->until->toDateString())->toBe('2026-11-12');
});
