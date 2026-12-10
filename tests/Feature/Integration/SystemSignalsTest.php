<?php

use App\Enums\Billing\InvoiceStatus;
use App\Enums\Comms\NotificationEvent;
use App\Events\Monitoring\IncidentOpened;
use App\Events\Monitoring\IncidentResolved;
use App\Models\Billing\Invoice;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Ops\HealthCheckResult;
use App\Models\User;
use App\Services\Integration\Sweeps\PwaHealthSweep;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthStatus;
use App\Settings\PwaSettings;
use App\Support\Pwa\HealthReport;
use App\Support\Security\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Integration\RecordingDispatcher;

function integrationHealth(HealthCheckKey $key, HealthStatus $status, string $code, array $metrics = []): HealthCheckResult
{
    return HealthCheckResult::query()->create([
        'check_key' => $key, 'status' => $status, 'message_code' => $code, 'metrics' => $metrics ?: null, 'checked_at' => now(),
    ]);
}

it('sends the invoice-issued notice when an invoice becomes issued, once', function () {
    $recorder = RecordingDispatcher::install();

    $draft = Invoice::factory()->create(['status' => InvoiceStatus::Draft]);
    $draft->forceFill(['status' => InvoiceStatus::Issued, 'issued_at' => now(), 'due_at' => now()->addDays(14), 'number' => 'INV-9'])->save();
    $draft->forceFill(['notes' => 'duzeltme'])->save();
    Invoice::factory()->create(['status' => InvoiceStatus::Void]);
    $direct = Invoice::factory()->create(['status' => InvoiceStatus::Issued]);

    expect($recorder->events())->toBe(['billing.invoice_issued', 'billing.invoice_issued'])
        ->and($recorder->contextOf(NotificationEvent::BillingInvoiceIssued)['data']['invoice.number'])->toBe('INV-9')
        ->and($recorder->contextOf(NotificationEvent::BillingInvoiceIssued)['dedupe'])->toBe('invoice-issued-'.$draft->public_id)
        ->and($recorder->calls[1]['context']['dedupe'])->toBe('invoice-issued-'.$direct->public_id);
});

it('maps monitoring incident open and resolve events to the catalog', function () {
    $incident = MonitoringIncident::factory()->create();
    $recorder = RecordingDispatcher::install();

    IncidentOpened::dispatch($incident);
    IncidentResolved::dispatch($incident);

    expect($recorder->events())->toBe(['monitoring.incident_opened', 'monitoring.incident_resolved'])
        ->and($recorder->calls[0]['context']['subject']->is($incident->monitor->installation))->toBeTrue()
        ->and($recorder->calls[0]['context']['data']['incident.title'])->toBe($incident->monitor->installation->label);
});

it('turns worsening health results into the specific system events, once per transition', function () {
    $recorder = RecordingDispatcher::install();

    integrationHealth(HealthCheckKey::DiskSpace, HealthStatus::Ok, 'ok', ['free_percent' => 60]);
    integrationHealth(HealthCheckKey::DiskSpace, HealthStatus::Warning, 'low', ['free_percent' => 12.5]);
    integrationHealth(HealthCheckKey::DiskSpace, HealthStatus::Warning, 'low', ['free_percent' => 12.0]);
    integrationHealth(HealthCheckKey::DiskSpace, HealthStatus::Critical, 'low', ['free_percent' => 3.0]);
    integrationHealth(HealthCheckKey::Scheduler, HealthStatus::Critical, 'stalled', ['last_run_age_seconds' => 400]);
    integrationHealth(HealthCheckKey::Queue, HealthStatus::Critical, 'many_failed', ['failed_24h' => 31]);
    integrationHealth(HealthCheckKey::Queue, HealthStatus::Ok, 'ok', ['failed_24h' => 0]);
    integrationHealth(HealthCheckKey::Cache, HealthStatus::Critical, 'check_failed');

    expect($recorder->events())->toBe(['system.disk_space_low', 'system.disk_space_low', 'system.scheduler_stalled', 'system.queue_failures_high']);

    $disk = collect($recorder->calls)->where('event', NotificationEvent::SystemDiskSpaceLow)->values();

    expect($disk[0]['context']['data'])->toBe(['usage_percent' => '87.5', 'threshold' => '85'])
        ->and($disk[1]['context']['data'])->toBe(['usage_percent' => '97', 'threshold' => '95'])
        ->and($recorder->contextOf(NotificationEvent::SystemQueueFailuresHigh)['data'])->toBe(['failed_count' => '31', 'threshold' => '20']);
});

it('routes signing key problems to the signing key events', function () {
    $recorder = RecordingDispatcher::install();

    integrationHealth(HealthCheckKey::SigningKeys, HealthStatus::Warning, 'rotation_due', ['key_age_days' => 400]);
    integrationHealth(HealthCheckKey::SigningKeys, HealthStatus::Critical, 'no_active_key');

    expect($recorder->events())->toBe(['signing_key.rotation_due', 'signing_key.check_failed'])
        ->and($recorder->contextOf(NotificationEvent::SigningKeyRotationDue)['data']['key_age_days'])->toBe('400');
});

it('alerts staff when an account is locked and owners when owner rights are granted from the command line', function () {
    $user = User::factory()->admin()->create();
    $recorder = RecordingDispatcher::install();

    SecurityLog::auth('login', $user);
    SecurityLog::auth('account_locked', $user, ['failed_count' => 5, 'minutes' => 15]);
    SecurityLog::security('owner_granted', $user);
    SecurityLog::security('password_changed', $user);

    expect($recorder->events())->toBe(['user.locked', 'security.sentinel_tamper'])
        ->and($recorder->contextOf(NotificationEvent::UserLocked)['data']['target_name'])->toBe($user->name);
});

it('notifies about PWA readiness problems when the failed check count grows', function () {
    $recorder = RecordingDispatcher::install();

    // Ortamdan bağımsız: renk ve TWA kontrollerini bilerek bozarız; en az iki madde başarısız olur.
    $settings = app(PwaSettings::class);
    $settings->theme_color = 'not-a-color';
    $settings->twa_package_name = 'com.example.app';
    $settings->twa_sha256_fingerprints = [];
    $settings->save();
    app()->forgetInstance(HealthReport::class);

    $failed = count(array_filter(app(HealthReport::class)->checks(), fn (bool $passed, string $key): bool => ! $passed && $key !== 'https', ARRAY_FILTER_USE_BOTH));
    Cache::forget('integration:pwa-health:issues');

    $first = app(PwaHealthSweep::class)->run(CarbonImmutable::now());
    $second = app(PwaHealthSweep::class)->run(CarbonImmutable::now());

    expect($failed)->toBeGreaterThanOrEqual(2)
        ->and($first)->toBe(1)
        ->and($second)->toBe(0)
        ->and($recorder->contextOf(NotificationEvent::PwaHealthDegraded)['data']['issue_count'])->toBe((string) $failed);
});
