<?php

use App\Filament\Pages\Support\Reports\DailyStatExporter;
use App\Filament\Pages\Support\Reports\SupportReports;
use App\Filament\Widgets\Support\ReportAgentBreakdown;
use App\Filament\Widgets\Support\ReportCsatChart;
use App\Filament\Widgets\Support\ReportOverviewStats;
use App\Filament\Widgets\Support\ReportQueueChart;
use App\Filament\Widgets\Support\ReportVolumeChart;
use App\Models\Support\DailyStat;
use App\Models\User;
use App\Services\Support\Reports\DailyStatsAggregator;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Feature\Support\Reports\ReportFixture;

beforeEach(function () {
    $this->fixture = ReportFixture::build();
    $this->filters = ['from' => ReportFixture::DAY, 'until' => ReportFixture::DAY, 'queue_id' => null];
});

it('is reachable under the support navigation group for authorized roles only', function (string $role, bool $allowed) {
    $this->actingAs(User::factory()->{$role}()->create());

    expect(SupportReports::canAccess())->toBe($allowed);
})->with([['owner', true], ['admin', true], ['support', true], ['editor', false]]);

it('renders the page and lists the stored daily summary rows', function () {
    app(DailyStatsAggregator::class)->aggregate(CarbonImmutable::parse(ReportFixture::DAY), CarbonImmutable::parse(ReportFixture::DAY));
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(SupportReports::class)
        ->set('filters', $this->filters)
        ->assertOk()
        ->assertCanSeeTableRecords(DailyStat::query()->whereNull('queue_id')->get())
        ->assertCanNotSeeTableRecords(DailyStat::query()->whereNotNull('queue_id')->get());
});

it('switches the table to a single queue through the filter form', function () {
    app(DailyStatsAggregator::class)->aggregate(CarbonImmutable::parse(ReportFixture::DAY), CarbonImmutable::parse(ReportFixture::DAY));
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(SupportReports::class)
        ->set('filters', [...$this->filters, 'queue_id' => $this->fixture->queueB->getKey()])
        ->assertCanSeeTableRecords(DailyStat::query()->where('queue_id', $this->fixture->queueB->getKey())->get())
        ->assertCanNotSeeTableRecords(DailyStat::query()->whereNull('queue_id')->get());
});

it('feeds every report widget with the selected filters', function () {
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(ReportOverviewStats::class, ['pageFilters' => $this->filters])
        ->assertSee(__('support_portal.reports.stats.sla_detail', ['met' => 1, 'total' => 3]))
        ->assertSee(trans_choice('support_portal.reports.stats.csat_detail', 2))
        ->assertSee('4,00 / 5');

    // Grafik bileşenleri izin ve filtreyle çizilir; her biri kendi başlığını yayar.
    foreach ([ReportVolumeChart::class, ReportCsatChart::class, ReportQueueChart::class] as $chart) {
        $component = Livewire::test($chart, ['pageFilters' => $this->filters])->assertOk();
        $component->assertSee((string) $component->instance()->getHeading());
    }

    Livewire::test(ReportAgentBreakdown::class, ['pageFilters' => $this->filters])->assertSee($this->fixture->agent->name);
});

it('keeps report widgets hidden from users without the permission', function () {
    $this->actingAs(User::factory()->editor()->create());

    expect(ReportOverviewStats::canView())->toBeFalse()
        ->and(ReportAgentBreakdown::canView())->toBeFalse();
});

it('offers the export only to users with the export permission', function () {
    $this->actingAs(User::factory()->support()->create());
    Livewire::test(SupportReports::class)->assertTableActionHidden('export');

    $this->actingAs(User::factory()->owner()->create());
    Livewire::test(SupportReports::class)->assertTableActionVisible('export');
});

it('exports the same columns the table shows', function () {
    $columns = collect(DailyStatExporter::getColumns())->map->getName()->all();

    expect($columns)->toContain('date', 'queue', 'created', 'resolved', 'reopened', 'first_response_p50_seconds', 'csat_count');
});
