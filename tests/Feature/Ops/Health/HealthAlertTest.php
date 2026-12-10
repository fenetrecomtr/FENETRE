<?php

use App\Models\Ops\HealthCheckResult;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Comms\NotificationDispatcher;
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

    // Önceki sonuç kritik: Cache denetimi şimdi sağlam döner, yani gerçek bir iyileşme geçişi oluşur.
    HealthCheckResult::query()->create(['check_key' => HealthCheckKey::Cache, 'status' => HealthStatus::Critical, 'message_code' => 'roundtrip_failed', 'checked_at' => now()->subMinute()]);

    $recovered = $runner->run(HealthCheckKey::Cache);
    $unchanged = $runner->run(HealthCheckKey::Cache);

    expect($recovered->get('cache')->status)->toBe(HealthStatus::Ok)
        ->and($unchanged->get('cache')->status)->toBe(HealthStatus::Ok);
    Notification::assertNothingSent();
});

it('retries an undelivered degradation on the next run even though the status did not change', function () {
    Notification::fake();
    $admin = User::factory()->owner()->create();
    $runner = app(HealthRunner::class);

    $runner->run(HealthCheckKey::Migrations);
    OpsMigrations::forgetLastSchemaMigration();

    // Bildirim hattı ilk kötüleşmede çöker: uyarı kaybolmamalı, bildirilmemiş diye işaretlenmeli.
    $real = app(NotificationDispatcher::class);
    $this->instance(NotificationDispatcher::class, Mockery::mock(NotificationDispatcher::class, fn ($mock) => $mock->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('down'))));
    app()->forgetInstance(HealthAlertNotifier::class);
    app()->forgetInstance(HealthRunner::class);
    app(HealthRunner::class)->run(HealthCheckKey::Migrations);
    Notification::assertNothingSent();

    // Hat düzelir; durum hâlâ critical (değişmedi) ama bekleyen uyarı yeniden denenir.
    $this->instance(NotificationDispatcher::class, $real);
    app()->forgetInstance(HealthAlertNotifier::class);
    app()->forgetInstance(HealthRunner::class);
    app(HealthRunner::class)->run(HealthCheckKey::Migrations);
    Notification::assertSentTo($admin, CatalogNotification::class, 1);

    // Başarıyla bildirildikten sonra tekrar gönderilmez.
    app(HealthRunner::class)->run(HealthCheckKey::Migrations);
    Notification::assertSentTo($admin, CatalogNotification::class, 1);
});
