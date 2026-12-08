<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Models\Comms\Suppression;
use App\Services\Comms\Address;

const GENERIC_SECRET = 'generic-hook-secret';

beforeEach(function () {
    config(['comms.hooks.generic.secret' => GENERIC_SECRET, 'comms.hooks.tolerance_seconds' => 300]);
    $this->message = OutboundMessage::factory()->status(MessageStatus::Sent)->create(['recipient_encrypted' => 'ada@example.com', 'recipient_hash' => Address::hash(MessageChannel::Mail, 'ada@example.com')]);
});

/** İmzalı genel webhook isteğini gönderir. */
function genericPost($test, array $body, ?int $timestamp = null, string $secret = GENERIC_SECRET, ?string $rawBody = null)
{
    $raw = $rawBody ?? json_encode($body);
    $timestamp ??= time();

    return $test->call('POST', '/hooks/comms/mail/generic', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SIGNATURE_TIMESTAMP' => (string) $timestamp,
        'HTTP_X_SIGNATURE' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret),
        'HTTP_ACCEPT' => 'application/json',
    ], $raw);
}

it('records a signed hard bounce and suppresses the address', function () {
    genericPost($this, ['id' => 'g1', 'event' => 'bounced_hard', 'message_ref' => $this->message->public_id, 'recipient' => 'ada@example.com', 'reason' => 'no such user'])->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Bounced)
        ->and(Suppression::query()->where('reason', 'bounce_hard')->count())->toBe(1);
});

it('rejects a bad signature, a stale timestamp and a missing secret', function () {
    $body = ['id' => 'g2', 'event' => 'bounced_hard', 'message_ref' => $this->message->public_id];

    genericPost($this, $body, secret: 'wrong')->assertUnauthorized();
    genericPost($this, $body, timestamp: time() - 4000)->assertUnauthorized();

    config(['comms.hooks.generic.secret' => '']);
    genericPost($this, $body)->assertUnauthorized();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Sent);
});

it('ignores a recipient that does not match the message (forged report)', function () {
    genericPost($this, ['id' => 'g3', 'event' => 'bounced_hard', 'message_ref' => $this->message->public_id, 'recipient' => 'other@example.com'])->assertAccepted();

    expect($this->message->fresh()->status)->toBe(MessageStatus::Sent)->and(Suppression::query()->count())->toBe(0);
});

it('survives malformed field types without a server error', function () {
    genericPost($this, ['id' => ['x'], 'event' => 'delivered', 'message_ref' => $this->message->public_id, 'occurred_at' => ['bad']])->assertAccepted();
    genericPost($this, ['event' => ['nested'], 'message_ref' => 5])->assertAccepted();
});
