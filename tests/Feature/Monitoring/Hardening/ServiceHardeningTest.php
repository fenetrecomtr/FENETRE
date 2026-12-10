<?php

use App\Contracts\Dashboard\MonitoringMetrics;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Enums\Monitoring\RollupGranularity;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\AlertSubscription;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\Rollup;
use App\Models\User;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Monitoring\Engine\MonitoringNotifier;
use App\Services\Monitoring\Incidents\IncidentManager;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Services\Monitoring\Retention\RetentionPruner;
use App\Services\Monitoring\Status\StatusSnapshotBuilder;
use App\Support\Dashboard\MonitoringSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Mockery\MockInterface;

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-10 12:30:00', config('app.timezone'));
    Date::setTestNow($this->now);
    Cache::flush();
});

describe('alert subscription channels (B-08)', function (): void {
    beforeEach(function (): void {
        $this->sent = [];
        $this->mock(NotificationDispatcher::class, function (MockInterface $mock): void {
            $mock->shouldReceive('dispatch')->andReturnUsing(function (NotificationEvent $event, array $context): DispatchResult {
                $this->sent[] = $context;

                return new DispatchResult(recipients: count($context['recipients']));
            });
        });
        $this->monitor = InstallationMonitor::factory()->up()->create();
    });

    function downChange(InstallationMonitor $monitor): MonitorStateChanged
    {
        return new MonitorStateChanged($monitor, HealthState::Up, HealthState::Down, StateReason::ConnectionFailed, null, CarbonImmutable::now());
    }

    it('limits delivery to the channel the user subscribed to', function (): void {
        $user = User::factory()->owner()->create();
        AlertSubscription::factory()->create(['user_id' => $user->id, 'channel' => AlertChannel::Database, 'min_state' => HealthState::Degraded]);

        app(MonitoringNotifier::class)->stateChanged(downChange($this->monitor));

        expect($this->sent)->toHaveCount(1)
            ->and($this->sent[0]['channels'])->toBe(['broadcast', 'database']);
    });

    it('lets mail subscribers receive mail only', function (): void {
        $user = User::factory()->owner()->create();
        AlertSubscription::factory()->create(['user_id' => $user->id, 'channel' => AlertChannel::Mail, 'min_state' => HealthState::Degraded]);

        app(MonitoringNotifier::class)->stateChanged(downChange($this->monitor));

        expect($this->sent[0]['channels'])->toBe(['mail']);
    });

    it('keeps catalog defaults for users without a subscription and groups the rest by channel', function (): void {
        $default = User::factory()->owner()->create();
        $dbOnly = User::factory()->admin()->create();
        AlertSubscription::factory()->create(['user_id' => $dbOnly->id, 'channel' => AlertChannel::Database, 'min_state' => HealthState::Degraded]);

        app(MonitoringNotifier::class)->stateChanged(downChange($this->monitor));

        $byChannels = collect($this->sent)->keyBy(fn (array $context): string => isset($context['channels']) ? implode(',', $context['channels']) : '*');

        expect($byChannels->keys()->sort()->values()->all())->toBe(['*', 'broadcast,database'])
            ->and($byChannels['*']['recipients'][0]->is($default))->toBeTrue()
            ->and($byChannels['broadcast,database']['recipients'][0]->is($dbOnly))->toBeTrue();
    });

    it('resolves recipients without a query per user', function (): void {
        $countQueries = function (): int {
            $queries = 0;
            DB::listen(function () use (&$queries): void {
                $queries++;
            });

            app(MonitoringNotifier::class)->stateChanged(downChange($this->monitor));

            return $queries;
        };

        User::factory()->owner()->count(3)->create();
        $few = $countQueries();

        // Kullanıcı, rol ve izinler toplu yüklenir; kullanıcı sayısı artınca sorgu sayısı artmaz.
        User::factory()->owner()->count(9)->create();
        $many = $countQueries();

        expect($many)->toBeLessThanOrEqual($few);
    });
});

describe('rollup and retention gaps (B-10)', function (): void {
    it('re-rolls the previous two hours by default so late results are included', function (): void {
        $monitor = InstallationMonitor::factory()->create();
        $hour = $this->now->subHours(3)->startOfHour();
        ProbeResult::factory()->create(['monitor_id' => $monitor->id, 'checked_at' => $hour->addMinutes(10)]);

        $this->artisan('monitoring:rollup')->assertSuccessful();

        expect(Rollup::query()->where('bucket_start', $hour)->exists())->toBeFalse();

        // Bir önceki saatin hesaplanmış satırı geç gelen sonuçla düzeltilir.
        $previous = $this->now->subHour()->startOfHour();
        ProbeResult::factory()->create(['monitor_id' => $monitor->id, 'checked_at' => $previous->addMinutes(5)]);
        $this->artisan('monitoring:rollup')->assertSuccessful();
        ProbeResult::factory()->create(['monitor_id' => $monitor->id, 'checked_at' => $previous->addMinutes(55)]);
        Date::setTestNow($this->now->addHour());
        $this->artisan('monitoring:rollup')->assertSuccessful();

        expect(Rollup::query()->where('monitor_id', $monitor->id)->where('bucket_start', $previous)->value('total_count'))->toBe(2);
    });

    it('keeps raw results of a monitor whose bucket is missing even when another monitor has one', function (): void {
        $first = InstallationMonitor::factory()->create();
        $second = InstallationMonitor::factory()->create();
        $old = $this->now->subDays(10)->setTime(8, 15);

        ProbeResult::factory()->create(['monitor_id' => $first->id, 'checked_at' => $old]);
        ProbeResult::factory()->create(['monitor_id' => $second->id, 'checked_at' => $old]);
        Rollup::factory()->create(['monitor_id' => $first->id, 'bucket_start' => $old->startOfHour(), 'total_count' => 1, 'ok_count' => 1]);

        $report = app(RetentionPruner::class)->run();

        expect($report->rolledHours)->toBe(1)
            ->and(Rollup::query()->where('monitor_id', $second->id)->where('granularity', RollupGranularity::Hour)->value('total_count'))->toBe(1)
            ->and(ProbeResult::query()->count())->toBe(0);
    });
});

describe('incident race and publishing (B-11, B-13)', function (): void {
    it('refuses to acknowledge an incident that was resolved in the meantime', function (): void {
        $incident = MonitoringIncident::factory()->create();
        $stale = MonitoringIncident::query()->findOrFail($incident->id);

        app(IncidentManager::class)->resolve($incident, IncidentResolveReason::Manual);

        expect(fn () => app(IncidentManager::class)->acknowledge($stale))->toThrow(DomainException::class)
            ->and($incident->fresh()->status)->toBe(IncidentStatus::Resolved);
    });

    it('opens an incident for a status page component without a monitor', function (): void {
        $component = Component::query()->create(['key' => 'license-api', 'group_key' => 'platform', 'name' => ['en' => 'License API']]);
        $manager = app(IncidentManager::class);

        $incident = $manager->openForComponent($component, null, HealthState::Down);
        $again = $manager->openForComponent($component);

        expect($incident->monitor_id)->toBeNull()
            ->and($incident->component_id)->toBe($component->id)
            ->and($again->is($incident))->toBeTrue()
            ->and($incident->component->is($component))->toBeTrue();

        $manager->resolve($incident, IncidentResolveReason::Manual);

        expect($incident->fresh()->status)->toBe(IncidentStatus::Resolved)
            ->and($manager->openForComponent($component)->is($incident))->toBeFalse();
    });

    it('publishes an incident with a public update on the status page without leaking internal data', function (): void {
        $manager = app(IncidentManager::class);
        $component = Component::query()->create(['key' => 'website', 'group_key' => 'platform', 'name' => ['en' => 'Website']]);
        $incident = $manager->openForComponent($component, null, HealthState::Degraded);

        expect(app(StatusSnapshotBuilder::class)->build('en')->activeIncidents)->toHaveCount(0);

        $body = array_fill_keys(array_keys(config('locales.supported')), 'We are investigating slow responses.');
        $manager->addUpdate($incident, IncidentUpdateKind::Investigating, $body, true);
        $manager->setPublic($incident, true);

        $snapshot = app(StatusSnapshotBuilder::class)->build('en');

        expect($snapshot->activeIncidents)->toHaveCount(1)
            ->and($snapshot->activeIncidents[0]->updates[0]->body)->toBe('We are investigating slow responses.');

        $manager->setPublic($incident, false);

        expect(app(StatusSnapshotBuilder::class)->build('en')->activeIncidents)->toHaveCount(0);
    });
});

describe('performance helpers (B-14)', function (): void {
    it('answers maintenance coverage from preloaded occurrences without more queries', function (): void {
        $monitor = InstallationMonitor::factory()->create();
        MaintenanceWindow::factory()->create(['applies_to_all' => true, 'starts_at' => $this->now->subHour(), 'duration_minutes' => 120]);
        $service = app(MaintenanceWindowService::class);
        $active = $service->activeOccurrences($this->now);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        expect($service->isCoveredBy($active, $monitor))->toBeTrue()
            ->and($queries)->toBe(0);
    });
});

describe('dashboard snapshot (B-13)', function (): void {
    it('counts maintenance, paused and pending monitors separately', function (): void {
        InstallationMonitor::factory()->up()->create();
        InstallationMonitor::factory()->create(['state' => 'maintenance']);
        InstallationMonitor::factory()->create(['state' => 'pending']);
        InstallationMonitor::factory()->paused()->create();

        $snapshot = app(MonitoringMetrics::class)->snapshot()->value;

        expect($snapshot)->toBeInstanceOf(MonitoringSnapshot::class)
            ->and($snapshot->total)->toBe(3)
            ->and($snapshot->maintenance)->toBe(1)
            ->and($snapshot->pending)->toBe(1)
            ->and($snapshot->paused)->toBe(1);
    });
});
