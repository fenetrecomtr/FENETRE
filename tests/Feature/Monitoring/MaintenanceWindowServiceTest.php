<?php

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\User;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Support\Monitoring\TimeInterval;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', config('app.timezone'));
    Date::setTestNow($this->now);
    $this->service = app(MaintenanceWindowService::class);
    $this->monitor = InstallationMonitor::factory()->create();
});

it('finds an active window that applies to all monitors', function (): void {
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->subMinutes(10), 'duration_minutes' => 60]);

    $occurrence = $this->service->activeFor($this->monitor, $this->now);

    expect($occurrence)->not->toBeNull()
        ->and($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeTrue();
});

it('ignores windows that have not started or already ended', function (): void {
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->addMinute(), 'duration_minutes' => 60]);
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->subHours(2), 'duration_minutes' => 60]);

    expect($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeFalse();
});

it('covers only the selected monitors when the window is not global', function (): void {
    $other = InstallationMonitor::factory()->create();
    $window = MaintenanceWindow::factory()->activeNow()->create(['applies_to_all' => false]);
    $window->monitors()->attach($this->monitor);

    expect($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeTrue()
        ->and($this->service->isUnderMaintenance($other, $this->now))->toBeFalse();
});

it('ignores cancelled, inactive and soft-deleted windows', function (): void {
    // İptal kaydı aktif bırakılır: yalnız cancelled_at süzgeci ayırt edilsin.
    MaintenanceWindow::factory()->activeNow()->create(['cancelled_at' => now()]);
    MaintenanceWindow::factory()->activeNow()->create(['is_active' => false]);
    MaintenanceWindow::factory()->activeNow()->create()->delete();

    expect($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeFalse();
});

it('finds an occurrence of a recurring window started long ago', function (): void {
    MaintenanceWindow::factory()->recurring(MaintenanceRecurrence::Daily)->create([
        'starts_at' => CarbonImmutable::parse('2026-01-01 11:30:00', config('app.timezone')),
        'duration_minutes' => 60,
    ]);

    expect($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeTrue()
        ->and($this->service->isUnderMaintenance($this->monitor, $this->now->addHour()))->toBeFalse();
});

it('does not apply a recurring window after its recurrence end', function (): void {
    MaintenanceWindow::factory()->recurring(MaintenanceRecurrence::Daily)->create([
        'starts_at' => CarbonImmutable::parse('2026-11-01 11:30:00', config('app.timezone')),
        'recurrence_ends_at' => CarbonImmutable::parse('2026-11-30 00:00:00', config('app.timezone')),
        'duration_minutes' => 60,
    ]);

    expect($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeFalse();
});

it('picks the occurrence that ends last when windows overlap', function (): void {
    MaintenanceWindow::factory()->create(['title' => 'Short', 'starts_at' => $this->now->subMinutes(5), 'duration_minutes' => 30]);
    MaintenanceWindow::factory()->create(['title' => 'Long', 'starts_at' => $this->now->subMinutes(5), 'duration_minutes' => 240]);

    expect($this->service->activeFor($this->monitor, $this->now)?->window->title)->toBe('Long')
        ->and($this->service->activeOccurrences($this->now))->toHaveCount(2);
});

it('suppresses notifications only when an active covering window asks for it', function (): void {
    $quiet = MaintenanceWindow::factory()->activeNow()->create(['suppress_notifications' => false]);

    expect($this->service->suppressesNotifications($this->monitor, $this->now))->toBeFalse();

    $quiet->update(['suppress_notifications' => true]);

    expect($this->service->suppressesNotifications($this->monitor, $this->now))->toBeTrue();
});

it('returns merged maintenance intervals clipped to the range', function (): void {
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->subHours(3), 'duration_minutes' => 120]);
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->subHours(2), 'duration_minutes' => 180]);
    MaintenanceWindow::factory()->create(['starts_at' => $this->now->subDays(5), 'duration_minutes' => 60]);

    $range = new TimeInterval($this->now->subHours(4), $this->now);
    $intervals = $this->service->intervalsFor($this->monitor, $range);

    // 09:00-11:00 ve 10:00-13:00 birleşir; bitiş aralık sonuna (12:00) kırpılır.
    expect($intervals)->toHaveCount(1)
        ->and($intervals[0]->start->format('H:i'))->toBe('09:00')
        ->and($intervals[0]->end->format('H:i'))->toBe('12:00')
        ->and($intervals[0]->seconds())->toBe(3 * 3600);
});

it('cancels a window without deleting it', function (): void {
    $window = MaintenanceWindow::factory()->activeNow()->create();
    $admin = User::factory()->admin()->create();

    $this->service->cancel($window, $admin, $this->now);

    $fresh = $window->fresh();

    expect($fresh->is_active)->toBeFalse()
        ->and($fresh->cancelled_at?->toDateTimeString())->toBe('2026-12-03 12:00:00')
        ->and($fresh->updated_by)->toBe($admin->id)
        ->and($this->service->isUnderMaintenance($this->monitor, $this->now))->toBeFalse();
});

it('counts overlaps through the real occurrences of recurring windows', function (): void {
    // Haftalık pencere ilk kez bir hafta önce başladı; bu hafta aynı saatte yeniden gerçekleşiyor.
    MaintenanceWindow::factory()->recurring(MaintenanceRecurrence::Weekly)->create([
        'starts_at' => $this->now->subWeek()->subHour(),
        'duration_minutes' => 120,
    ]);
    $window = MaintenanceWindow::factory()->create(['starts_at' => $this->now->addDay(), 'duration_minutes' => 30]);

    expect($this->service->overlappingCount($this->now->subMinutes(10), $this->now->addMinutes(10), true, []))->toBe(1)
        ->and($this->service->overlappingCount($this->now->addDays(3), $this->now->addDays(3)->addHour(), true, []))->toBe(0)
        ->and($this->service->overlappingCount($this->now->addDay(), $this->now->addDay()->addMinutes(10), true, [], $window))->toBe(0);
});

it('ends a running window now by shortening its duration', function (): void {
    $window = MaintenanceWindow::factory()->activeNow()->create();
    $admin = User::factory()->admin()->create();

    $this->service->endNow($window, $admin, $this->now);

    expect($window->fresh()->duration_minutes)->toBe(10)
        ->and($window->fresh()->updated_by)->toBe($admin->id);
});

it('duplicates a window unpublished and shifts its recurrence end with the new start', function (): void {
    $window = MaintenanceWindow::factory()->recurring(MaintenanceRecurrence::Weekly)->create([
        'starts_at' => $this->now->subMonth(),
        'recurrence_ends_at' => $this->now->subMonth()->addMonths(2),
        'is_public' => true,
        'public_message' => ['tr' => 'Bakım'],
    ]);
    $window->monitors()->attach($this->monitor);

    $copy = $this->service->duplicate($window->load('monitors'), 'Kopya', null, $this->now->addDay());

    expect($copy->title)->toBe('Kopya')
        ->and($copy->is_public)->toBeFalse()
        ->and($copy->public_message)->toBeEmpty()
        ->and($copy->recurrence_ends_at->greaterThan($copy->starts_at))->toBeTrue()
        ->and($copy->monitors->modelKeys())->toBe([$this->monitor->id]);
});
