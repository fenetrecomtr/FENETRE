<?php

use App\Enums\Comms\MessageEventType;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Drivers\TwilioGateway;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Comms\Transport\SmsMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| Twilio sözleşme testleri: canlı hesaba çıkılmaz; `Http::fake` ile istek biçimi, hata sınıflaması, imza doğrulama ve
| durum çağrısı işleme sınanır. Gerçek hesapla doğrulama adımları docs/website-comms-external-services.md'dedir.
*/

const TWILIO_TEST_TOKEN = 'twilio-auth-token-value';

function twilio(array $override = []): TwilioGateway
{
    return new TwilioGateway([...['account_sid' => 'AC123', 'password' => TWILIO_TEST_TOKEN, 'from' => '+15005550006'], ...$override]);
}

/** Twilio'nun belgelenmiş algoritmasıyla imzalar (HMAC-SHA1, adres + sıralı alanlar). */
function twilioSign(array $fields, string $token = TWILIO_TEST_TOKEN): string
{
    ksort($fields);
    $payload = TwilioGateway::callbackUrl();

    foreach ($fields as $key => $value) {
        $payload .= $key.$value;
    }

    return base64_encode(hash_hmac('sha1', $payload, $token, true));
}

beforeEach(function () {
    config(['comms.sms.twilio' => ['account_sid' => 'AC123', 'password' => TWILIO_TEST_TOKEN, 'from' => '+15005550006']]);
    app(SmsGatewayManager::class)->flush();
});

it('posts a form request with basic auth, the status callback and a sender number', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1', 'status' => 'queued'], 201)]);

    $result = twilio()->send(new SmsMessage('+4915112345678', 'Hallo', 'ref-1'));

    expect($result->accepted)->toBeTrue()->and($result->providerMessageId)->toBe('SM1')->and($result->driver)->toBe('twilio');
    Http::assertSent(function (Request $request): bool {
        return str_ends_with($request->url(), '/Accounts/AC123/Messages.json')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:'.TWILIO_TEST_TOKEN))
            && $request['To'] === '+4915112345678'
            && $request['From'] === '+15005550006'
            && $request['Body'] === 'Hallo'
            && $request['StatusCallback'] === TwilioGateway::callbackUrl()
            && ! isset($request['MessagingServiceSid']);
    });
});

it('uses the messaging service sid when the sender starts with MG', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM2', 'status' => 'queued'], 201)]);

    twilio(['from' => 'MG0123456789'])->send(new SmsMessage('+31612345678', 'Hallo', 'ref-2'));

    Http::assertSent(fn (Request $request): bool => $request['MessagingServiceSid'] === 'MG0123456789' && ! isset($request['From']));
});

it('classifies Twilio errors', function (int $status, array $body, bool $permanent) {
    Http::fake(['api.twilio.com/*' => Http::response($body, $status)]);

    $result = twilio()->send(new SmsMessage('+4915112345678', 'x', 'ref'));

    expect($result->accepted)->toBeFalse()->and($result->permanent)->toBe($permanent);
})->with([
    'invalid number' => [400, ['code' => 21211, 'message' => 'invalid'], true],
    'unsubscribed' => [400, ['code' => 21610, 'message' => 'stop'], true],
    'bad credentials' => [401, ['code' => 20003, 'message' => 'auth'], true],
    'rate limit' => [429, ['code' => 20429, 'message' => 'slow down'], false],
    'server error' => [503, ['message' => 'down'], false],
]);

it('treats a connection error as temporary and never leaks the token', function () {
    Http::fake(fn () => throw new ConnectionException('timeout contacting host'));

    $result = twilio()->send(new SmsMessage('+4915112345678', 'x', 'ref'));

    expect($result->permanent)->toBeFalse()->and((string) $result->error)->not->toContain(TWILIO_TEST_TOKEN);
});

it('refuses to send without configuration', function () {
    $result = twilio(['account_sid' => '', 'from' => null])->send(new SmsMessage('+4915112345678', 'x', 'ref'));

    expect($result->permanent)->toBeTrue()->and(twilio(['password' => null])->validateConfiguration())->not->toBe([]);
});

it('accepts a correctly signed delivery callback once and records delivery', function () {
    $message = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'twilio', 'provider_message_id' => 'SM9']);
    $fields = ['MessageSid' => 'SM9', 'MessageStatus' => 'delivered', 'To' => '+4915112345678'];

    $this->post(TwilioGateway::callbackUrl(), $fields, ['X-Twilio-Signature' => twilioSign($fields)])->assertAccepted();
    $this->post(TwilioGateway::callbackUrl(), $fields, ['X-Twilio-Signature' => twilioSign($fields)])->assertAccepted();

    expect($message->fresh()->status->value)->toBe('delivered')
        ->and($message->events()->where('type', MessageEventType::Delivered->value)->count())->toBe(1);
});

it('records a failed delivery with the Twilio error code', function () {
    $message = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'twilio', 'provider_message_id' => 'SM10']);
    $fields = ['MessageSid' => 'SM10', 'MessageStatus' => 'undelivered', 'ErrorCode' => '30003'];

    $this->post(TwilioGateway::callbackUrl(), $fields, ['X-Twilio-Signature' => twilioSign($fields)])->assertAccepted();

    expect($message->fresh()->status->value)->toBe('failed')
        ->and($message->events()->where('type', 'failed')->first()->detail)->toContain('30003');
});

it('rejects a wrong, missing or tampered signature and writes nothing', function () {
    $message = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'twilio', 'provider_message_id' => 'SM11']);
    $fields = ['MessageSid' => 'SM11', 'MessageStatus' => 'delivered'];

    $this->post(TwilioGateway::callbackUrl(), $fields)->assertUnauthorized();
    $this->post(TwilioGateway::callbackUrl(), $fields, ['X-Twilio-Signature' => twilioSign($fields, 'other-token')])->assertUnauthorized();
    $this->post(TwilioGateway::callbackUrl(), [...$fields, 'MessageStatus' => 'failed'], ['X-Twilio-Signature' => twilioSign($fields)])->assertUnauthorized();

    expect($message->fresh()->status->value)->toBe('sent');
});

it('rejects every callback while the auth token is not configured', function () {
    config(['comms.sms.twilio.password' => null]);
    app(SmsGatewayManager::class)->flush();
    $fields = ['MessageSid' => 'SM12', 'MessageStatus' => 'delivered'];

    $this->post(TwilioGateway::callbackUrl(), $fields, ['X-Twilio-Signature' => twilioSign($fields)])->assertUnauthorized();
});

it('reads the balance', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['balance' => '12.3400', 'currency' => 'USD'])]);

    expect(twilio()->balance())->toBe('12.3400');
});
