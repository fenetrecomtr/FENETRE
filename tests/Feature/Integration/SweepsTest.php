<?php

use App\Contracts\Comms\SmsGateway;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\CheckOutcome;
use App\Models\Api\ApiRequestLog;
use App\Models\Api\WebhookEndpoint;
use App\Models\Billing\Invoice;
use App\Models\Comms\OutboundMessage;
use App\Models\License;
use App\Models\LicenseCheckLog;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Integration\Signals\SystemSignals;
use App\Services\Integration\Sweeps\ApiTokenAbuseSweep;
use App\Services\Integration\Sweeps\ApiTokenExpirySweep;
use App\Services\Integration\Sweeps\InvoiceOverdueSweep;
use App\Services\Integration\Sweeps\LicenseCheckFailureSweep;
use App\Services\Integration\Sweeps\LicenseExpirySweep;
use App\Services\Integration\Sweeps\MessageHealthSweep;
use App\Services\Integration\Sweeps\SecurityTxtSweep;
use App\Services\Integration\Sweeps\SmsBalanceSweep;
use App\Services\Integration\Sweeps\Sweep;
use App\Services\Integration\Sweeps\SweepGroup;
use App\Services\Integration\Sweeps\SweepRunner;
use App\Services\Integration\Sweeps\WebhookDisabledSweep;
use App\Settings\SeoSettings;
use Carbon\CarbonImmutable;
use Tests\Feature\Integration\RecordingDispatcher;

require_once dirname(__DIR__).'/Webhooks/WebhookTestHelpers.php';

function sweepNow(): CarbonImmutable
{
    return CarbonImmutable::now();
}

it('sends expiring notices with the smallest matching threshold and the expired notice once the date passes', function () {
    $in5 = License::factory()->create(['expires_at' => now()->addDays(5)]);
    $in20 = License::factory()->create(['expires_at' => now()->addDays(20)]);
    License::factory()->create(['expires_at' => now()->addDays(90)]);
    License::factory()->create(['expires_at' => null]);
    $expired = License::factory()->create(['expires_at' => now()->subDay()]);
    License::factory()->create(['expires_at' => now()->subDays(60)]);
    License::factory()->suspended()->create(['expires_at' => now()->addDays(3)]);
    $recorder = RecordingDispatcher::install();

    $sent = app(LicenseExpirySweep::class)->run(sweepNow());

    expect($sent)->toBe(3)
        ->and($recorder->count(NotificationEvent::LicenseExpiring))->toBe(2)
        ->and($recorder->count(NotificationEvent::LicenseExpired))->toBe(1);

    $byLicense = collect($recorder->calls)->keyBy(fn (array $call): string => $call['context']['subject']->public_id);

    expect($byLicense[$in5->public_id]['context']['dedupe'])->toStartWith('expiring-'.$in5->public_id.'-7-')
        ->and($byLicense[$in5->public_id]['context']['data']['license.days_left'])->toBe('5')
        ->and($byLicense[$in20->public_id]['context']['dedupe'])->toStartWith('expiring-'.$in20->public_id.'-30-')
        ->and($byLicense[$expired->public_id]['event'])->toBe(NotificationEvent::LicenseExpired);
});

it('does not send a second message for the same expiry when the sweep runs again (real pipeline)', function () {
    $license = License::factory()->create(['expires_at' => now()->addDays(5)]);
    $license->customer->forceFill(['email' => 'owner@example.test'])->save();
    $license->customer->refresh();

    app(LicenseExpirySweep::class)->run(sweepNow());
    app(LicenseExpirySweep::class)->run(sweepNow());

    expect(OutboundMessage::query()->where('event', 'license.expiring')->where('channel', MessageChannel::Mail)->count())->toBe(1);
});

it('reminds about overdue invoices weekly and ignores paid, void and not-yet-due invoices', function () {
    $overdue = Invoice::factory()->create(['status' => InvoiceStatus::Issued, 'due_at' => now()->subDays(2), 'number' => 'INV-1']);
    $older = Invoice::factory()->create(['status' => InvoiceStatus::Issued, 'due_at' => now()->subDays(15)]);
    Invoice::factory()->create(['status' => InvoiceStatus::Issued, 'due_at' => now()->addDay()]);
    Invoice::factory()->create(['status' => InvoiceStatus::Paid, 'due_at' => now()->subDays(2)]);
    Invoice::factory()->create(['status' => InvoiceStatus::Issued, 'due_at' => now()->subWeeks(10)]);
    $recorder = RecordingDispatcher::install();

    $sent = app(InvoiceOverdueSweep::class)->run(sweepNow());

    $dedupes = collect($recorder->calls)->pluck('context.dedupe')->all();

    expect($sent)->toBe(2)
        ->and($dedupes)->toContain('invoice-overdue-'.$overdue->public_id.'-0', 'invoice-overdue-'.$older->public_id.'-2')
        ->and($recorder->contextOf(NotificationEvent::BillingInvoiceOverdue)['data']['invoice.total'])->toBe('120.0000 TRY');
});

it('warns token owners a week, three days and one day before expiry and skips revoked tokens', function () {
    $owner = User::factory()->admin()->create();
    $tokens = app(TokenService::class);
    $soon = $tokens->issue($owner, 'soon', [ApiScope::CustomersRead->value], 3);
    $revoked = $tokens->issue($owner, 'gone', [ApiScope::CustomersRead->value], 3);
    $tokens->revoke($revoked->token);
    $tokens->issue($owner, 'later', [ApiScope::CustomersRead->value], 30);
    $recorder = RecordingDispatcher::install();

    $sent = app(ApiTokenExpirySweep::class)->run(sweepNow());

    expect($sent)->toBe(1)
        ->and($recorder->contextOf(NotificationEvent::ApiTokenExpiring)['data']['token.name'])->toBe('soon')
        ->and($recorder->contextOf(NotificationEvent::ApiTokenExpiring)['dedupe'])->toBe('api-token-expiring-'.$soon->token->getKey().'-3');
});

it('detects a license check failure spike only above the minimum volume and rate', function () {
    LicenseCheckLog::factory()->count(30)->create(['outcome' => CheckOutcome::Active]);
    LicenseCheckLog::factory()->count(5)->create(['outcome' => CheckOutcome::Invalid]);
    $recorder = RecordingDispatcher::install();

    expect(app(LicenseCheckFailureSweep::class)->run(sweepNow()))->toBe(0);

    LicenseCheckLog::factory()->count(20)->create(['outcome' => CheckOutcome::Expired]);
    LicenseCheckLog::factory()->count(50)->create(['outcome' => CheckOutcome::RateLimited]);

    expect(app(LicenseCheckFailureSweep::class)->run(sweepNow()))->toBe(1)
        ->and($recorder->contextOf(NotificationEvent::LicenseCheckFailureSpike)['data'])->toBe(['failure_rate' => '45', 'window_minutes' => '15']);
});

it('stays quiet on a handful of failing calls', function () {
    LicenseCheckLog::factory()->count(5)->create(['outcome' => CheckOutcome::Invalid]);
    $recorder = RecordingDispatcher::install();

    expect(app(LicenseCheckFailureSweep::class)->run(sweepNow()))->toBe(0)->and($recorder->calls)->toBe([]);
});

it('reports automatically disabled webhook endpoints but not manual ones', function () {
    $failing = webhookEndpoint(attributes: ['name' => 'Auto']);
    $failing->disable(WebhookEndpoint::DISABLED_FAILURES);
    $manual = webhookEndpoint(attributes: ['name' => 'Manual']);
    $manual->disable(WebhookEndpoint::DISABLED_MANUAL);
    $recorder = RecordingDispatcher::install();

    expect(app(WebhookDisabledSweep::class)->run(sweepNow()))->toBe(1)
        ->and($recorder->contextOf(NotificationEvent::WebhookEndpointDisabled)['data'])->toBe(['endpoint.name' => 'Auto', 'reason' => WebhookEndpoint::DISABLED_FAILURES]);
});

it('flags repeated rejected API calls from one address', function () {
    ApiRequestLog::query()->insert(array_map(fn (int $i): array => [
        'method' => 'GET', 'path' => '/api/x', 'status' => 401, 'duration_ms' => 3, 'ip' => '203.0.113.9', 'created_at' => now(),
    ], range(1, 25)));
    ApiRequestLog::query()->insert(array_map(fn (int $i): array => [
        'method' => 'GET', 'path' => '/api/x', 'status' => 401, 'duration_ms' => 3, 'ip' => '203.0.113.10', 'created_at' => now(),
    ], range(1, 3)));
    $recorder = RecordingDispatcher::install();

    expect(app(ApiTokenAbuseSweep::class)->run(sweepNow()))->toBe(1)
        ->and($recorder->contextOf(NotificationEvent::ApiTokenAbuseSuspected)['data'])->toBe(['token.name' => '-', 'ip' => '203.0.113.9', 'attempts' => '25']);
});

it('measures mail bounce and sms failure rates on settled, non-test messages only', function () {
    OutboundMessage::factory()->count(18)->create(['channel' => MessageChannel::Mail, 'status' => MessageStatus::Delivered]);
    OutboundMessage::factory()->count(2)->create(['channel' => MessageChannel::Mail, 'status' => MessageStatus::Bounced]);
    OutboundMessage::factory()->count(30)->create(['channel' => MessageChannel::Mail, 'status' => MessageStatus::Queued]);
    OutboundMessage::factory()->count(4)->create(['channel' => MessageChannel::Sms, 'status' => MessageStatus::Failed]);
    OutboundMessage::factory()->count(6)->create(['channel' => MessageChannel::Sms, 'status' => MessageStatus::Delivered]);
    OutboundMessage::factory()->count(10)->create(['channel' => MessageChannel::Sms, 'status' => MessageStatus::Failed, 'is_test' => true]);
    $recorder = RecordingDispatcher::install();

    expect(app(MessageHealthSweep::class)->run(sweepNow()))->toBe(2)
        ->and($recorder->contextOf(NotificationEvent::SystemMailBounceRateHigh)['data']['bounce_rate'])->toBe('10')
        ->and($recorder->contextOf(NotificationEvent::SystemSmsFailureSpike)['data']['failure_rate'])->toBe('40');
});

it('does not read an sms balance from drivers that cannot report one', function () {
    $recorder = RecordingDispatcher::install();

    expect(app(SmsBalanceSweep::class)->run(sweepNow()))->toBe(0)->and($recorder->calls)->toBe([]);
});

it('warns once the sms balance falls below the threshold and stays quiet at or above it', function (?string $balance, int $expected) {
    $gateway = Mockery::mock(SmsGateway::class);
    $gateway->shouldReceive('balance')->andReturn($balance);
    $manager = Mockery::mock(SmsGatewayManager::class);
    $manager->shouldReceive('driver')->andReturn($gateway);
    $recorder = RecordingDispatcher::install();

    expect((new SmsBalanceSweep($manager, app(SystemSignals::class)))->run(sweepNow()))->toBe($expected);

    if ($expected === 1) {
        expect($recorder->contextOf(NotificationEvent::SystemSmsBalanceLow)['data'])->toBe(['balance' => $balance, 'threshold' => '100']);
    } else {
        expect($recorder->calls)->toBe([]);
    }
})->with([
    'below threshold' => ['42', 1],
    'at threshold' => ['100', 0],
    'above threshold' => ['5000', 0],
    'not numeric' => ['n/a', 0],
]);

it('warns when the published security.txt is about to expire and stays quiet otherwise', function () {
    $recorder = RecordingDispatcher::install();
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com'];
    $settings->security_expires = now()->addDays(10)->toDateString();
    $settings->save();

    expect(app(SecurityTxtSweep::class)->run(sweepNow()))->toBe(0);

    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);

    expect(app(SecurityTxtSweep::class)->run(sweepNow()))->toBe(1)
        ->and($recorder->contextOf(NotificationEvent::SeoSecurityTxtExpiring)['data']['days_left'])->toBeIn(['9', '10']);

    $settings->security_expires = now()->addMonths(6)->toDateString();
    $settings->save();

    expect(app(SecurityTxtSweep::class)->run(sweepNow()))->toBe(0);
});

it('runs one sweep failure without stopping the others and groups sweeps for the scheduler', function () {
    $runner = app(SweepRunner::class);
    $names = fn (SweepGroup $group): array => array_map(fn (Sweep $sweep): string => $sweep->name(), $runner->sweeps($group));

    expect($names(SweepGroup::Frequent))->toBe(['license-check-failures', 'webhook-disabled', 'api-token-abuse', 'message-health'])
        ->and($names(SweepGroup::Hourly))->toBe(['sms-balance'])
        ->and($names(SweepGroup::Daily))->toBe(['license-expiry', 'invoice-overdue', 'api-token-expiry', 'security-txt-expiry', 'pwa-health']);

    app()->bind(LicenseCheckFailureSweep::class, fn () => throw new RuntimeException('boom'));

    $results = $runner->run(SweepGroup::Frequent);

    expect($results)->toHaveKeys(['webhook-disabled', 'api-token-abuse', 'message-health', LicenseCheckFailureSweep::class])
        ->and($results[LicenseCheckFailureSweep::class])->toBeNull()
        ->and($results['webhook-disabled'])->toBe(0)
        ->and($results)->not->toHaveKey('license-expiry');
});

it('runs every group through the artisan command and rejects unknown groups', function () {
    $this->artisan('integration:sweep', ['--group' => 'daily'])->assertSuccessful();
    $this->artisan('integration:sweep', ['--group' => 'nope'])->assertExitCode(2);
});
