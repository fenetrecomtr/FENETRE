<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Api\PersonalAccessToken;
use App\Models\Api\WebhookDelivery;
use App\Models\Comms\InboundEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;
use App\Services\Comms\Address;
use App\Services\Comms\Drivers\InboundEventLedger;
use App\Services\Comms\Mail\DsnBounceParser;
use App\Services\Comms\Mail\MailEventProcessor;
use App\Services\Comms\MessageSender;
use App\Services\Comms\Recipient;
use App\Services\Comms\Transport\LaravelMailTransport;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Webhooks\DeliverWebhookJob;
use App\Services\Webhooks\EndpointDisabledNotifier;
use App\Services\Webhooks\WebhookSigner;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/CommsHelpers.php';

/*
| W6 bağımsız inceleme regresyonları: sahte bounce, olay kaybı, tekrar oynatma, SMS maliyet sınırı, geçersiz adres,
| iptal edilmiş jetonun yenilenmesi, genişletilmiş SSRF aralıkları.
*/

function dsnFor(string $ref, ?string $finalRecipient): string
{
    $recipient = $finalRecipient !== null ? "Final-Recipient: rfc822; {$finalRecipient}\r\n" : '';

    return "Message-ID: <d1@mx.test>\r\nContent-Type: multipart/report; report-type=delivery-status; boundary=b\r\n\r\n"
        ."--b\r\nContent-Type: message/delivery-status\r\n\r\n{$recipient}Action: failed\r\nStatus: 5.1.1\r\n\r\n"
        ."--b\r\nContent-Type: text/rfc822-headers\r\n\r\nX-Message-Ref: {$ref}\r\n\r\n--b--";
}

it('ignores a bounce report whose recipient does not match the message recipient', function () {
    $message = OutboundMessage::factory()->status(MessageStatus::Sent)->create(['recipient_encrypted' => 'ada@example.com', 'recipient_hash' => Address::hash(MessageChannel::Mail, 'ada@example.com')]);

    $spoofed = (new DsnBounceParser)->parse(dsnFor($message->public_id, 'someone-else@example.com'));
    $counts = app(MailEventProcessor::class)->process('imap', [$spoofed]);

    expect($counts['ignored'])->toBe(1)
        ->and($message->fresh()->status)->toBe(MessageStatus::Sent);

    $genuine = (new DsnBounceParser)->parse(dsnFor($message->public_id, 'Ada@Example.com'));
    app(MailEventProcessor::class)->process('imap', [$genuine]);

    expect($message->fresh()->status)->toBe(MessageStatus::Bounced);
});

it('rejects a delivery-status bounce that names no final recipient', function () {
    $message = OutboundMessage::factory()->status(MessageStatus::Sent)->create();

    expect((new DsnBounceParser)->parse(dsnFor($message->public_id, null)))->toBeNull();
});

it('lets an interrupted inbound event be claimed again but never a finished one', function () {
    $ledger = app(InboundEventLedger::class);

    $first = $ledger->claim('mailgun', 'evt-1', '{}');
    $retry = $ledger->claim('mailgun', 'evt-1', '{}');

    expect($retry?->getKey())->toBe($first->getKey());

    $ledger->complete($first, InboundEventLedger::PROCESSED);

    expect($ledger->claim('mailgun', 'evt-1', '{}'))->toBeNull()
        ->and(InboundEvent::query()->count())->toBe(1);
});

it('refuses to replay a captured Mailgun signature with a different body', function () {
    config(['comms.hooks.mailgun.signing_key' => 'k', 'comms.hooks.tolerance_seconds' => 300]);
    Cache::flush();
    $timestamp = (string) time();
    $signature = ['timestamp' => $timestamp, 'token' => 'replay-token', 'signature' => hash_hmac('sha256', $timestamp.'replay-token', 'k')];

    $this->postJson('/hooks/comms/mail/mailgun', ['signature' => $signature, 'event-data' => ['id' => 'a', 'event' => 'delivered']])->assertAccepted();
    $this->postJson('/hooks/comms/mail/mailgun', ['signature' => $signature, 'event-data' => ['id' => 'b', 'event' => 'complained']])->assertUnauthorized();
});

it('caps SMS sent to one number per day', function () {
    config(['comms.sms.max_per_recipient_per_day' => 2]);
    $recipient = Recipient::raw(null, 'tr', 'Ada', '+905551112233');
    $sender = app(MessageSender::class);

    $data = ['customer.name' => 'x', 'plan.name' => 'p', 'payment.amount' => '1', 'reason' => 'r'];

    $sent = collect(range(1, 4))->map(fn () => $sender->send($recipient, NotificationEvent::SubscriptionRenewalFailed, MessageChannel::Sms, $data));

    expect($sent->filter()->count())->toBe(2)
        ->and(OutboundMessage::query()->where('channel', 'sms')->count())->toBe(2);
});

it('never applies the daily SMS cap to critical events', function () {
    config(['comms.sms.max_per_recipient_per_day' => 2]);
    $recipient = Recipient::raw(null, 'tr', 'Ada', '+905551112233');
    $sender = app(MessageSender::class);

    $sent = collect(range(1, 4))->map(fn () => $sender->send($recipient, NotificationEvent::MonitoringInstallationDown, MessageChannel::Sms, ['installation.name' => 'x']));

    expect($sent->filter()->count())->toBe(4);
});

it('treats a malformed recipient address as a permanent failure', function () {
    $result = (new LaravelMailTransport)->send(new MailEnvelope("ada@example.com\r\nBcc: x@evil.test", 'Konu', '<p>x</p>', 'x', 'ref'));

    expect($result->accepted)->toBeFalse()->and($result->permanent)->toBeTrue();
});

it('does not renew a revoked token', function () {
    $owner = User::factory()->admin()->create();
    $service = app(TokenService::class);
    $issued = $service->issue($owner, 'ci', [ApiScope::CustomersRead->value]);
    $service->revoke($issued->token);

    expect(fn () => $service->renew(PersonalAccessToken::query()->findOrFail($issued->token->getKey())))->toThrow(InvalidArgumentException::class);
});

it('blocks tunnelling IPv6 ranges that embed private IPv4 addresses', function () {
    $guard = new WebhookUrlGuard(fn () => []);

    expect($guard->isPublic('2002:7f00:1::1'))->toBeFalse()
        ->and($guard->isPublic('2001:0:4136:e378:8000:63bf:3fff:fdd2'))->toBeFalse()
        ->and($guard->isPublic('2606:4700:4700::1111'))->toBeTrue();
});

it('exposes the provider hook, inbound mailbox and price settings in config', function () {
    expect(config('comms.hooks.tolerance_seconds'))->toBeInt()
        ->and(array_key_exists('signing_key', config('comms.hooks.mailgun')))->toBeTrue()
        ->and(config('comms.mail.inbound'))->toBeArray()
        ->and(config('comms.sms.unit_prices'))->toHaveKey('*')
        ->and(config('api.webhooks.max_endpoints'))->toBeInt();
});

it('abandons a pending webhook retry when the circuit breaker opens', function () {
    require_once __DIR__.'/../Webhooks/WebhookTestHelpers.php';
    webhookUseResolver();
    Queue::fake();
    Http::fake(['*' => Http::response('boom', 503)]);
    config(['api.webhooks.disable_after_failures' => 1]);
    $delivery = webhookDelivery(webhookEndpoint());

    (new DeliverWebhookJob($delivery->getKey()))->handle(app(WebhookUrlGuard::class), app(WebhookSigner::class), app(EndpointDisabledNotifier::class));

    expect($delivery->fresh()->status)->toBe(WebhookDelivery::STATUS_ABANDONED)
        ->and($delivery->fresh()->next_attempt_at)->toBeNull()
        ->and($delivery->endpoint->fresh()->is_active)->toBeFalse();
    Queue::assertNothingPushed();
});

it('schedules the message log retention prune', function () {
    $events = collect(app(Schedule::class)->events())->map(fn ($event) => $event->command)->implode(' ');

    expect($events)->toContain('comms:prune');
});
