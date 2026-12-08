<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\InboundEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\Comms\Suppression;
use App\Services\Comms\Address;

const MAILGUN_KEY = 'test-signing-key';

beforeEach(function () {
    config(['comms.hooks.mailgun.signing_key' => MAILGUN_KEY, 'comms.hooks.postmark.token' => 'pm-token', 'comms.hooks.tolerance_seconds' => 300]);
    $this->message = OutboundMessage::factory()->status(MessageStatus::Sent)->create(['recipient_encrypted' => 'ada@example.com', 'provider_message_id' => 'mg-1']);
});

/** İmzalı Mailgun gövdesi üretir. */
function mailgunPayload(string $event, string $severity, string $id, string $messageId, ?int $timestamp = null, ?string $key = MAILGUN_KEY): array
{
    $timestamp ??= time();
    $token = 'tok'.$id;

    return [
        'signature' => ['timestamp' => (string) $timestamp, 'token' => $token, 'signature' => hash_hmac('sha256', $timestamp.$token, (string) $key)],
        'event-data' => [
            'id' => $id, 'event' => $event, 'severity' => $severity, 'timestamp' => $timestamp,
            'message' => ['headers' => ['message-id' => $messageId]],
            'delivery-status' => ['description' => 'mailbox unavailable'],
        ],
    ];
}

it('records a hard bounce and suppresses the address', function () {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'permanent', 'e1', 'mg-1'))
        ->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Bounced)
        ->and(Suppression::query()->where('address_hash', Address::hash(MessageChannel::Mail, 'ada@example.com'))->where('reason', 'bounce_hard')->exists())->toBeTrue()
        ->and(InboundEvent::query()->where('source', 'mailgun')->where('result', 'processed')->count())->toBe(1);
});

it('records a soft bounce as an event only', function () {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'temporary', 'e2', 'mg-1'))->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Sent)
        ->and($this->message->events()->where('type', 'bounced_soft')->count())->toBe(1)
        ->and(Suppression::query()->count())->toBe(0);
});

it('rejects a wrong signature and writes nothing', function () {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'permanent', 'e3', 'mg-1', key: 'other-key'))->assertUnauthorized();

    expect(InboundEvent::query()->count())->toBe(0)->and(Suppression::query()->count())->toBe(0)
        ->and($this->message->fresh()->status)->toBe(MessageStatus::Sent);
});

it('rejects a stale timestamp (replay) and an unconfigured key', function () {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('delivered', '', 'e4', 'mg-1', time() - 4000))->assertUnauthorized();

    config(['comms.hooks.mailgun.signing_key' => '']);
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('delivered', '', 'e5', 'mg-1', key: ''))->assertUnauthorized();
});

it('applies a repeated provider event once', function () {
    $payload = mailgunPayload('delivered', '', 'e6', 'mg-1');

    $this->postJson('/hooks/comms/mail/mailgun', $payload)->assertAccepted();
    $this->postJson('/hooks/comms/mail/mailgun', $payload)->assertAccepted();

    expect(InboundEvent::query()->where('provider_event_id', 'e6')->count())->toBe(1)
        ->and($this->message->events()->where('type', 'delivered')->count())->toBe(1);
});

it('ignores an event for an unknown message but keeps the proof', function () {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'permanent', 'e7', 'nobody'))->assertAccepted();

    expect(InboundEvent::query()->where('provider_event_id', 'e7')->value('result'))->toBe('ignored')
        ->and(Suppression::query()->count())->toBe(0);
});

it('handles postmark spam complaints with the shared token', function () {
    $payload = ['RecordType' => 'SpamComplaint', 'ID' => 99, 'MessageID' => 'mg-1', 'Details' => 'abuse'];

    $this->postJson('/hooks/comms/mail/postmark', $payload)->assertUnauthorized();
    $this->postJson('/hooks/comms/mail/postmark', $payload, ['X-Comms-Token' => 'pm-token'])->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Complained)
        ->and(Suppression::query()->where('reason', 'complaint')->exists())->toBeTrue();
});

it('resolves the message by our reference when the provider sends it', function () {
    $payload = ['RecordType' => 'Bounce', 'Type' => 'HardBounce', 'ID' => 5, 'MessageID' => 'unrelated', 'Metadata' => ['message_ref' => $this->message->public_id]];

    $this->postJson('/hooks/comms/mail/postmark', $payload, ['X-Comms-Token' => 'pm-token'])->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Bounced);
});

it('returns 404 for an unknown provider and never serves GET', function () {
    $this->postJson('/hooks/comms/mail/nope', [])->assertNotFound();
    // GET adresleri sitenin yedek yönlendiricisine düşer: uç noktanın varlığı sızmaz, yanıt sayfa bulunamadı olur.
    $this->getJson('/hooks/comms/mail/mailgun')->assertNotFound();
});

it('answers 429 once failed verifications pile up, yet still accepts a valid request', function () {
    foreach (range(1, 29) as $ignored) {
        $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'permanent', 'x', 'mg-1', key: 'other-key'))->assertUnauthorized();
    }

    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('failed', 'permanent', 'x', 'mg-1', key: 'other-key'))->assertStatus(429);
    $this->postJson('/hooks/comms/mail/mailgun', mailgunPayload('delivered', '', 'ok1', 'mg-1'))->assertAccepted();
});
