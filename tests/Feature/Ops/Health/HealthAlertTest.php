<?php

use App\Models\Ops\HealthCheckResult;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Ops\Health\HealthAlertNotifier;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\OpsMigrations;

it('logs status transitions to the ops activity log and notifies administrators once per cooldown', function () {
    Notification::fake();
    $admin = User::factory()->owner()->create();
    $runner = app(HealthRunner::class);

    $runner->run(HealthCheckKey::Migrations);
    expect(Activity::query()->where('log_name', 'ops')->count())->toBe(1);

    OpsMigrations::forgetLastSchemaMigration();

    $runner->run(HealthCheckKey::Migrations);
    $runner->run(HealthCheckKey::Migrations);

    $transitions = Activity::query()->where('log_name', 'ops')->where('event', 'health_status_changed')->get();

    expect($transitions)->toHaveCount(2)
        ->and($transitions->last()->properties['to'])->toBe('critical')
        ->and($transitions->last()->properties['from'])->toBe('ok');

    Notification::assertSentTo($admin, CatalogNotification::class, 1);
});

it('does not notify again within thirty minutes for the same check and status, but does after', function () {
    Notification::fake();
    User::factory()->owner()->create();
    $notifier = app(HealthAlertNotifier::class);

    $first = HealthCheckResult::query()->create(['check_key' => HealthCheckKey::Cache, 'status' => HealthStatus::Critical, 'message_code' => 'roundtrip_failed', 'checked_at' => now()]);

    $notifier->notify($first);
    $notifier->notify($first);
    Notification::assertSentTimes(CatalogNotification::class, 1);

    $this->travel(31)->minutes();
    $notifier->notify($first);
    Notification::assertSentTimes(CatalogNotification::class, 2);
});

it('does not notify when a check recovers or stays unchanged', function () {
    Notification::fake();
    User::factory()->owner()->create();
    $runner = app(HealthRunner::class);

    $runner->run(HealthCheckKey::Cache);
    $runner->run(HealthCheckKey::Cache);

    Notification::assertNothingSent();
});
