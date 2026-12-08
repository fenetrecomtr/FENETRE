<?php

use App\Enums\Comms\MessageEventType;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Drivers\CommsDriverRegistrar;
use App\Services\Comms\Drivers\NetgsmGateway;
use App\Services\Comms\Sms\SmsReportPoller;
use App\Services\Comms\Sms\SmsReportProcessor;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Comms\Transport\SmsMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const NETGSM_TEST_PASSWORD = 'pw-secret-value';

function netgsm(array $override = []): NetgsmGateway
{
    return new NetgsmGateway([...['usercode' => 'u100', 'password' => NETGSM_TEST_PASSWORD, 'header' => 'HDR'], ...$override]);
}

function smsMessage(string $to = '+905321112233'): SmsMessage
{
    return new SmsMessage($to, 'Merhaba', 'ref-1');
}

it('sends with basic auth and a national recipient and returns the job id', function () {
    Http::fake(['api.netgsm.com.tr/*' => Http::response(['code' => '00', 'jobid' => '777', 'description' => 'success'])]);

    $result = netgsm()->send(smsMessage());

    expect($result->accepted)->toBeTrue()->and($result->providerMessageId)->toBe('777');
    Http::assertSent(function (Request $request) {
        return str_ends_with($request->url(), '/sms/rest/v2/send')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('u100:'.NETGSM_TEST_PASSWORD))
            && $request['messages'][0]['no'] === '5321112233'
            && $request['msgheader'] === 'HDR';
    });
});

it('prefixes foreign numbers with 00', function () {
    Http::fake(['*' => Http::response(['code' => '00', 'jobid' => '1'])]);

    netgsm()->send(smsMessage('+4915123456789'));

    Http::assertSent(fn (Request $request) => $request['messages'][0]['no'] === '004915123456789');
});

it('classifies provider errors', function (string $code, bool $permanent) {
    Http::fake(['*' => Http::response(['code' => $code])]);

    $result = netgsm()->send(smsMessage());

    expect($result->accepted)->toBeFalse()->and($result->permanent)->toBe($permanent);
})->with([
    'invalid credentials' => ['30', true],
    'header not defined' => ['40', true],
    'invalid params' => ['70', true],
    'duplicate' => ['85', true],
    'system busy' => ['100', false],
    'limit' => ['80', false],
]);

it('treats timeouts as temporary and never leaks the password', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28 password='.NETGSM_TEST_PASSWORD));

    $result = netgsm()->send(smsMessage());

    expect($result->accepted)->toBeFalse()->and($result->permanent)->toBeFalse()
        ->and($result->error)->not->toContain(NETGSM_TEST_PASSWORD);
});

it('fails permanently without any network call when configuration is incomplete', function () {
    Http::fake();

    $result = netgsm(['header' => ''])->send(smsMessage());

    expect($result->permanent)->toBeTrue()
        ->and(netgsm(['usercode' => null])->validateConfiguration())->not->toBeEmpty()
        ->and(netgsm()->validateConfiguration())->toBe([]);
    Http::assertNothingSent();
});

it('reads the balance', function () {
    Http::fake(['*' => Http::response(['code' => '00', 'balance' => 125.5])]);

    expect(netgsm()->balance())->toBe('125.5');
});

it('turns pulled reports into delivered/failed events idempotently', function () {
    $delivered = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'netgsm', 'provider_message_id' => 'J1']);
    $failed = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'netgsm', 'provider_message_id' => 'J2']);
    $pending = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'netgsm', 'provider_message_id' => 'J3']);

    Http::fake(['*/report' => Http::response(['code' => '00', 'jobs' => [
        ['jobid' => 'J1', 'status' => 1], ['jobid' => 'J2', 'status' => 3], ['jobid' => 'J3', 'status' => 0],
    ]])]);
    config(['comms.sms.netgsm' => ['usercode' => 'u', 'password' => 'p', 'header' => 'H']]);
    app(SmsGatewayManager::class);
    CommsDriverRegistrar::sms($manager = app(SmsGatewayManager::class));
    $poller = new SmsReportPoller($manager, app(SmsReportProcessor::class));

    $first = $poller->poll($manager->driver('netgsm'));
    $second = $poller->poll($manager->driver('netgsm'));

    expect($first['processed'])->toBe(2)
        ->and($second['processed'])->toBe(0)
        ->and($delivered->fresh()->status->value)->toBe('delivered')
        ->and($failed->fresh()->status->value)->toBe('failed')
        ->and($pending->fresh()->status->value)->toBe('sent')
        ->and($delivered->events()->where('type', MessageEventType::Delivered->value)->count())->toBe(1);
});
