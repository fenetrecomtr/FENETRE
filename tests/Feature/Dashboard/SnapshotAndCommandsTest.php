<?php

use App\Enums\BillingPeriod;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Customer;
use App\Models\Dashboard\DashboardAlertDismissal;
use App\Models\Dashboard\DashboardDailySnapshot;
use App\Models\Dashboard\SearchRecentItem;
use App\Models\User;
use App\Services\Dashboard\DailySnapshotCapturer;
use App\Support\Dashboard\Security\SecurityAlertKey;
use Illuminate\Console\Scheduling\Schedule;
use Symfony\Component\Console\Exception\InvalidOptionException;

it('writes one row per metric and currency and stays idempotent for the same day', function () {
    Customer::query()->create(['type' => 'organization', 'name' => 'Acme', 'locale' => 'tr']);
    $subscription = Subscription::factory()->create(['billing_period' => BillingPeriod::Monthly]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'unit_amount' => '100.0000']);

    $first = app(DailySnapshotCapturer::class)->capture();
    $second = app(DailySnapshotCapturer::class)->capture();

    $mrr = DashboardDailySnapshot::query()->where('metric_key', 'mrr')->get()->keyBy('currency');

    expect($first)->toBe(6) // 3 para birimi MRR + 3 sayaç
        ->and($second)->toBe(0)
        ->and(DashboardDailySnapshot::query()->count())->toBe(6)
        ->and($mrr['TRY']->amount)->toBe('100.0000')
        ->and($mrr['EUR']->amount)->toBe('0.0000')
        ->and(DashboardDailySnapshot::query()->where('metric_key', 'customers_total')->first())
        ->currency->toBe('XXX')
        ->count->toBe(2); // eklenen müşteri + abonelik fabrikasının müşterisi
});

it('never rewrites history: an existing day keeps its original value', function () {
    $this->artisan('dashboard:snapshot')->assertSuccessful();
    Customer::query()->create(['type' => 'organization', 'name' => 'Late', 'locale' => 'tr']);
    $this->artisan('dashboard:snapshot')->assertSuccessful();

    expect(DashboardDailySnapshot::query()->where('metric_key', 'customers_total')->value('count'))->toBe(0);
});

it('offers no way to write a snapshot for another day', function () {
    expect(fn () => $this->artisan('dashboard:snapshot', ['--date' => '2026-01-15']))->toThrow(InvalidOptionException::class);

    expect(DashboardDailySnapshot::query()->count())->toBe(0);
});

it('treats snapshots as append-only', function () {
    $snapshot = DashboardDailySnapshot::factory()->create();

    expect(fn () => $snapshot->update(['count' => 5]))->toThrow(LogicException::class)
        ->and(fn () => $snapshot->delete())->toThrow(LogicException::class);
});

it('warms the cache without errors and prunes only expired helper rows', function () {
    $this->artisan('dashboard:warm')->assertSuccessful();

    $user = User::factory()->create();
    DashboardAlertDismissal::query()->create(['user_id' => $user->id, 'alert_key' => SecurityAlertKey::DebugMode->value, 'snoozed_until' => now()->subMinute()]);
    DashboardAlertDismissal::query()->create(['user_id' => $user->id, 'alert_key' => SecurityAlertKey::FailedJobs->value, 'snoozed_until' => now()->addHour()]);
    SearchRecentItem::query()->create(['user_id' => $user->id, 'entity_type' => 'customer', 'entity_public_id' => str_repeat('A', 26), 'title' => 'Old', 'visited_at' => now()->subDays(200)]);
    SearchRecentItem::query()->create(['user_id' => $user->id, 'entity_type' => 'customer', 'entity_public_id' => str_repeat('B', 26), 'title' => 'New', 'visited_at' => now()]);

    $this->artisan('dashboard:prune')->assertSuccessful();

    expect(DashboardAlertDismissal::query()->count())->toBe(1)
        ->and(SearchRecentItem::query()->pluck('title')->all())->toBe(['New']);
});

it('schedules warming every five minutes, the snapshot daily at 00:10 UTC and pruning daily', function () {
    $events = collect(app(Schedule::class)->events());
    $find = fn (string $command) => $events->first(fn ($event) => str_contains($event->command, $command));

    expect($find('dashboard:warm')->expression)->toBe('*/5 * * * *')
        ->and($find('dashboard:snapshot')->expression)->toBe('10 0 * * *')
        ->and($find('dashboard:snapshot')->timezone)->toBe('UTC')
        ->and($find('dashboard:prune')->expression)->toBe('45 3 * * *');
});
