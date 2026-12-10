<?php

use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;

/*
| İmza doğrulanmış olsa bile sağlayıcı verisi beklenmedik tipte gelebilir: 500 yerine olay güvenle atlanır.
*/

beforeEach(function () {
    config(['comms.hooks.mailgun.signing_key' => 'k', 'comms.hooks.postmark.token' => 'pm-token', 'comms.hooks.tolerance_seconds' => 300]);
    $this->message = OutboundMessage::factory()->status(MessageStatus::Sent)->create(['provider_message_id' => 'mg-1']);
});

/** Verilen `event-data` ile imzalı Mailgun gövdesi. */
function mailgunBody(mixed $eventData): array
{
    $timestamp = time();
    $token = 'tok'.bin2hex(random_bytes(4));

    return ['signature' => ['timestamp' => (string) $timestamp, 'token' => $token, 'signature' => hash_hmac('sha256', $timestamp.$token, 'k')], 'event-data' => $eventData];
}

it('does not fail on mailgun payloads with unexpected types', function (mixed $eventData) {
    $this->postJson('/hooks/comms/mail/mailgun', mailgunBody($eventData))->assertAccepted();
})->with([
    'message is a string' => [['id' => 'e1', 'event' => 'delivered', 'message' => 'oops']],
    'headers is a string' => [['id' => 'e2', 'event' => 'delivered', 'message' => ['headers' => 'oops']]],
    'user variables is a list' => [['id' => 'e3', 'event' => 'delivered', 'user-variables' => 'oops']],
    'delivery status is a string' => [['id' => 'e4', 'event' => 'failed', 'severity' => 'permanent', 'delivery-status' => 'oops']],
    'timestamp is an array' => [['id' => 'e5', 'event' => 'delivered', 'timestamp' => ['x']]],
    'event data is a string' => ['oops'],
    'id is an array' => [['id' => ['x'], 'event' => 'delivered']],
]);

it('does not fail on postmark payloads with unexpected types', function (array $payload) {
    $this->postJson('/hooks/comms/mail/postmark', $payload, ['X-Comms-Token' => 'pm-token'])->assertAccepted();
})->with([
    'metadata is a string' => [['RecordType' => 'Delivery', 'MessageID' => 'p1', 'Metadata' => 'oops']],
    'message id is an array' => [['RecordType' => 'Delivery', 'MessageID' => ['x']]],
    'bad date' => [['RecordType' => 'Bounce', 'Type' => 'HardBounce', 'MessageID' => 'p2', 'BouncedAt' => 'not a date']],
    'details is an array' => [['RecordType' => 'SpamComplaint', 'MessageID' => 'p3', 'Details' => ['x']]],
]);

it('answers 429 after repeated failed verifications but never throttles a valid request', function () {
    foreach (range(1, 29) as $ignored) {
        $this->postJson('/hooks/comms/mail/postmark', ['RecordType' => 'Delivery', 'MessageID' => 'x'], ['X-Comms-Token' => 'wrong'])->assertUnauthorized();
    }

    $this->postJson('/hooks/comms/mail/postmark', ['RecordType' => 'Delivery', 'MessageID' => 'x'], ['X-Comms-Token' => 'wrong'])->assertStatus(429);

    // Aynı IP'den gelen geçerli istek, kova dolu olsa bile kabul edilir.
    $this->postJson('/hooks/comms/mail/postmark', ['RecordType' => 'Delivery', 'MessageID' => 'ok'], ['X-Comms-Token' => 'pm-token'])->assertAccepted();
});

it('does not count successful deliveries toward the limit', function () {
    foreach (range(1, 40) as $i) {
        $this->postJson('/hooks/comms/mail/postmark', ['RecordType' => 'Delivery', 'MessageID' => 'ok-'.$i], ['X-Comms-Token' => 'pm-token'])->assertAccepted();
    }

    // Kırk geçerli istek kovayı doldurmadıysa ilk geçersiz istek 429 değil 401 alır.
    $this->postJson('/hooks/comms/mail/postmark', ['RecordType' => 'Delivery', 'MessageID' => 'x'], ['X-Comms-Token' => 'wrong'])->assertUnauthorized();
});
