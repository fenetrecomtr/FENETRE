<?php

use App\Enums\Support\InboundOutcome;
use App\Enums\Support\MailboxDriver;
use App\Filament\Resources\Support\Mailboxes\Pages\EditSupportMailbox;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMailbox;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;

const WEBHOOK_SECRET = 'whsec-test-secret-value';

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 10:00:00');
    $this->queue = SupportTestHelpers::defaultQueue();
});

afterEach(fn () => Carbon::setTestNow());

function webhookMailbox(string $provider, bool $active = true): SupportMailbox
{
    return SupportMailbox::query()->create([
        'name' => 'Inbound',
        'driver' => MailboxDriver::Webhook,
        'provider' => $provider,
        'address' => 'help@desk.example.net',
        'queue_id' => test()->queue->getKey(),
        'webhook_secret' => WEBHOOK_SECRET,
        'is_active' => $active,
    ]);
}

function genericRequest(SupportMailbox $mailbox, string $raw, ?int $timestamp = null, ?string $secret = null): TestResponse
{
    $body = json_encode(['raw' => $raw], JSON_THROW_ON_ERROR);
    $timestamp ??= now()->timestamp;
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret ?? WEBHOOK_SECRET);

    return test()->call('POST', route('support.inbound', ['mailbox' => $mailbox->public_id]), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_TIMESTAMP' => (string) $timestamp,
        'HTTP_X_SIGNATURE' => $signature,
    ], $body);
}

it('accepts a correctly signed generic payload and opens a ticket', function () {
    $mailbox = webhookMailbox('generic');

    genericRequest($mailbox, Mail::fixture('plain_new_ticket.eml'))->assertStatus(202)->assertJson(['status' => 'accepted']);

    $ticket = Ticket::query()->sole();
    expect($ticket->requester_email)->toBe('deniz@customer.example.test')
        ->and(InboundEmail::query()->sole()->outcome)->toBe(InboundOutcome::TicketCreated);
    expect(Storage::disk('support_raw')->allFiles())->toHaveCount(1);
});

it('rejects wrong signature, stale timestamp and replayed requests', function () {
    $mailbox = webhookMailbox('generic');
    $raw = Mail::fixture('plain_new_ticket.eml');

    genericRequest($mailbox, $raw, secret: 'wrong-secret')->assertUnauthorized();
    genericRequest($mailbox, $raw, now()->subHour()->timestamp)->assertUnauthorized();
    expect(Ticket::query()->count())->toBe(0);

    // Tolerans dışı gelecek tarihli damga da (saat farkı ya da sahte damga) reddedilir.
    genericRequest($mailbox, $raw, now()->addHour()->timestamp)->assertUnauthorized();

    $stamp = now()->timestamp;
    genericRequest($mailbox, $raw, $stamp)->assertStatus(202);
    genericRequest($mailbox, $raw, $stamp)->assertUnauthorized();
});

it('does not reveal inactive, deleted or non-webhook mailboxes', function () {
    $inactive = webhookMailbox('generic', active: false);
    genericRequest($inactive, Mail::fixture('plain_new_ticket.eml'))->assertNotFound();

    $imap = Mail::mailbox($this->queue, 'imap@desk.example.net');
    genericRequest($imap, Mail::fixture('plain_new_ticket.eml'))->assertNotFound();
});

it('rejects oversized bodies', function () {
    config(['support.webhook.max_body_kb' => 1]);
    $mailbox = webhookMailbox('generic');

    genericRequest($mailbox, str_repeat('A', 2048))->assertStatus(413);
});

it('answers 422 when the payload carries no usable message', function () {
    $mailbox = webhookMailbox('generic');

    genericRequest($mailbox, '   ')->assertStatus(422);
});

it('verifies the mailgun HMAC signature and consumes the token once', function () {
    $mailbox = webhookMailbox('mailgun');
    $timestamp = (string) now()->timestamp;
    $token = 'mg-token-123';
    $payload = [
        'timestamp' => $timestamp,
        'token' => $token,
        'signature' => hash_hmac('sha256', $timestamp.$token, WEBHOOK_SECRET),
        'body-mime' => Mail::fixture('plain_new_ticket.eml'),
    ];

    $this->postJson(route('support.inbound', ['mailbox' => $mailbox->public_id]), [...$payload, 'signature' => 'bad'])->assertUnauthorized();
    $this->postJson(route('support.inbound', ['mailbox' => $mailbox->public_id]), $payload)->assertStatus(202);
    $this->postJson(route('support.inbound', ['mailbox' => $mailbox->public_id]), $payload)->assertUnauthorized();

    expect(Ticket::query()->count())->toBe(1);
});

it('authenticates postmark by basic auth password and rebuilds the message from JSON', function () {
    $mailbox = webhookMailbox('postmark');
    $payload = [
        'FromFull' => ['Email' => 'ayse@customer.example.test', 'Name' => 'Ayşe'],
        'ToFull' => [['Email' => 'help@desk.example.net', 'Name' => '']],
        'CcFull' => [['Email' => 'cc@customer.example.test', 'Name' => '']],
        'Subject' => 'Postmark deneme',
        'TextBody' => 'Merhaba, yardım rica ediyorum.',
        'Headers' => [
            ['Name' => 'Message-ID', 'Value' => '<pm-1@customer.example.test>'],
            ['Name' => 'Authentication-Results', 'Value' => 'mx.desk.example.net; dmarc=pass header.from=customer.example.test'],
            ['Name' => 'X-Unlisted', 'Value' => 'dropped'],
        ],
        'Attachments' => [['Name' => 'not.txt', 'Content' => base64_encode('hello'), 'ContentType' => 'text/plain']],
    ];
    $url = route('support.inbound', ['mailbox' => $mailbox->public_id]);

    $this->postJson($url, $payload, ['Authorization' => 'Basic '.base64_encode('inbound:wrong')])->assertUnauthorized();
    $response = $this->postJson($url, $payload, ['Authorization' => 'Basic '.base64_encode('inbound:'.WEBHOOK_SECRET)]);
    $response->assertStatus(202);

    $ticket = Ticket::query()->sole();
    expect($ticket->subject)->toBe('Postmark deneme')
        ->and($ticket->requester_email)->toBe('ayse@customer.example.test')
        ->and($ticket->sender_verified)->toBeTrue()
        ->and($ticket->messages()->first()->getMedia('attachments')->pluck('file_name')->all())->toBe(['not.txt'])
        ->and(InboundEmail::query()->sole()->message_id)->toBe('pm-1@customer.example.test');
});

it('shows the real webhook URL in the mailbox form', function () {
    $mailbox = webhookMailbox('generic');
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(EditSupportMailbox::class, ['record' => $mailbox->getRouteKey()])
        ->assertFormSet(['webhook_url' => route('support.inbound', ['mailbox' => $mailbox->public_id])]);
});

it('limits requests per mailbox and address', function () {
    config(['support.rate_limits.inbound_webhook_per_minute' => 2]);
    $mailbox = webhookMailbox('generic');

    foreach (range(1, 2) as $i) {
        genericRequest($mailbox, 'bad', secret: 'wrong-'.$i)->assertStatus(401);
    }

    genericRequest($mailbox, 'bad', secret: 'wrong-3')->assertStatus(429);
});
