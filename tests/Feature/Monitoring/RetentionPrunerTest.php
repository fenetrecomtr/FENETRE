<?php

use App\Enums\Monitoring\RollupGranularity;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Retention\RetentionPruner;
use App\Settings\MonitoringSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Date;

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-10 12:30:00', config('app.timezone'));
    Date::setTestNow($this->now);
    $this->monitor = InstallationMonitor::factory()->create();
    $this->pruner = app(RetentionPruner::class);
});

/** Belirtilen zamanda ham sonuç ekler. */
function rawResult(InstallationMonitor $monitor, CarbonImmutable $at, bool $ok = true): void
{
    $factory = ProbeResult::factory()->state(['monitor_id' => $monitor->id, 'checked_at' => $at]);

    ($ok ? $factory : $factory->failed())->create();
}

it('rolls expired raw results into hourly rollups before deleting them', function (): void {
    $old = $this->now->subDays(10)->setTime(8, 15);
    rawResult($this->monitor, $old);
    rawResult($this->monitor, $old->addMinutes(5), ok: false);
    rawResult($this->monitor, $this->now->subDays(2));

    $report = $this->pruner->run();

    $rollup = Rollup::query()->where('granularity', RollupGranularity::Hour)->firstOrFail();

    expect($report->probeResults)->toBe(2)->and($report->rolledHours)->toBe(1)
        ->and(ProbeResult::query()->count())->toBe(1)
        ->and($rollup->total_count)->toBe(2)->and($rollup->ok_count)->toBe(1)->and($rollup->failed_count)->toBe(1);
});

it('does not re-roll an hour that already has a rollup', function (): void {
    $old = $this->now->subDays(10)->setTime(8, 15);
    rawResult($this->monitor, $old);
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'bucket_start' => $old->startOfHour(), 'total_count' => 99, 'ok_count' => 99]);

    $report = $this->pruner->run();

    expect($report->rolledHours)->toBe(0)
        ->and(Rollup::query()->firstOrFail()->total_count)->toBe(99)
        ->and(ProbeResult::query()->count())->toBe(0);
});

it('rolls expired hourly rollups into daily ones before deleting them', function (): void {
    $oldHour = $this->now->subDays(100)->setTime(9, 0);
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'bucket_start' => $oldHour, 'total_count' => 10, 'ok_count' => 8, 'failed_count' => 2]);
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'bucket_start' => $oldHour->addHour(), 'total_count' => 5, 'ok_count' => 5, 'failed_count' => 0]);

    $report = $this->pruner->run();

    $daily = Rollup::query()->where('granularity', RollupGranularity::Day)->firstOrFail();

    expect($report->hourlyRollups)->toBe(2)->and($report->rolledDays)->toBe(1)
        ->and(Rollup::query()->where('granularity', RollupGranularity::Hour)->count())->toBe(0)
        ->and($daily->total_count)->toBe(15)->and($daily->failed_count)->toBe(2);
});

it('deletes expired daily rollups and state changes but keeps incidents', function (): void {
    $day = $this->now->subDays(900)->startOfDay();
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'granularity' => RollupGranularity::Day, 'bucket_start' => $day]);
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'granularity' => RollupGranularity::Day, 'bucket_start' => $this->now->subDays(10)->startOfDay()]);
    StateChange::factory()->create(['monitor_id' => $this->monitor->id, 'changed_at' => $this->now->subDays(900)]);
    StateChange::factory()->create(['monitor_id' => $this->monitor->id, 'changed_at' => $this->now->subDays(5)]);
    MonitoringIncident::factory()->for($this->monitor, 'monitor')->resolved()->create(['started_at' => $this->now->subDays(900)]);

    $report = $this->pruner->run();

    expect($report->dailyRollups)->toBe(1)->and($report->stateChanges)->toBe(1)
        ->and(Rollup::query()->count())->toBe(1)
        ->and(StateChange::query()->count())->toBe(1)
        ->and(MonitoringIncident::query()->count())->toBe(1);
});

it('reports without writing or deleting in dry-run mode', function (): void {
    $old = $this->now->subDays(10)->setTime(8, 15);
    rawResult($this->monitor, $old);
    Rollup::factory()->create(['monitor_id' => $this->monitor->id, 'bucket_start' => $this->now->subDays(100)->setTime(9, 0)]);
    StateChange::factory()->create(['monitor_id' => $this->monitor->id, 'changed_at' => $this->now->subDays(900)]);

    $report = $this->pruner->run(dryRun: true);

    expect($report->dryRun)->toBeTrue()
        ->and($report->probeResults)->toBe(1)->and($report->hourlyRollups)->toBe(1)->and($report->stateChanges)->toBe(1)
        ->and($report->rolledHours)->toBe(1)->and($report->rolledDays)->toBe(1)
        ->and(ProbeResult::query()->count())->toBe(1)
        ->and(Rollup::query()->count())->toBe(1)
        ->and(StateChange::query()->count())->toBe(1);
});

it('honors the configured retention periods', function (): void {
    $settings = app(MonitoringSettings::class);
    $settings->raw_retention_days = 1;
    $settings->save();

    rawResult($this->monitor, $this->now->subDays(2));
    rawResult($this->monitor, $this->now->subHours(5));

    $report = app(RetentionPruner::class)->run();

    expect($report->probeResults)->toBe(1)->and(ProbeResult::query()->count())->toBe(1);
});

it('runs through the artisan command', function (): void {
    rawResult($this->monitor, $this->now->subDays(10));

    $this->artisan('monitoring:prune', ['--dry-run' => true])->assertSuccessful();
    expect(ProbeResult::query()->count())->toBe(1);

    $this->artisan('monitoring:prune')->assertSuccessful();
    expect(ProbeResult::query()->count())->toBe(0);
});

it('rolls through the artisan command and registers the schedule', function (): void {
    rawResult($this->monitor, $this->now->subHour()->startOfHour()->addMinutes(10));

    $this->artisan('monitoring:rollup')->assertSuccessful();

    expect(Rollup::query()->where('granularity', RollupGranularity::Hour)->count())->toBe(1);

    $commands = collect(app(Schedule::class)->events())->map(fn ($event): string => (string) $event->command);

    $hourlyRollup = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_ends_with((string) $event->command, 'monitoring:rollup'));

    expect($commands->contains(fn (string $command): bool => str_contains($command, 'monitoring:prune')))->toBeTrue()
        ->and($commands->contains(fn (string $command): bool => str_contains($command, 'monitoring:rollup --day')))->toBeTrue()
        ->and($hourlyRollup)->not->toBeNull()
        ->and($hourlyRollup->expression)->toBe('5 * * * *');
});
