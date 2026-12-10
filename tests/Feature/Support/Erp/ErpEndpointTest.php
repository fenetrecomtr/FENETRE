<?php

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\TicketService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Support\SupportTestHelpers;

const ERP_BASE = '/api/support/v1';

/** Etkin aktivasyonlu lisans ve ERP isteklerinde kullanılacak kimlik alanları. */
function erpLicense(): array
{
    static $sequence = 0;

    $license = License::factory()->create();
    $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => 'erp'.++$sequence.'.customer.example.test']);

    return [$license, $activation, ['key' => $license->key, 'domain' => $activation->domain]];
}

function erpOpen(array $auth, array $extra = []): TestResponse
{
    return test()->postJson(ERP_BASE.'/tickets', [
        ...$auth,
        'subject' => 'PDF olusmuyor',
        'message' => 'Fatura PDF olusturma hata veriyor.',
        'contact_name' => 'Deniz Kaya',
        'contact_email' => 'deniz@customer.example.test',
        ...$extra,
    ]);
}

beforeEach(function () {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
});

it('opens a ticket bound to the license with the documented response shape', function () {
    [$license, $activation, $auth] = erpLicense();
    $request = json_decode(file_get_contents(__DIR__.'/fixtures/open_ticket_request.json'), true);
    $request = [...$request, ...$auth, 'idempotency_key' => '01JH0000000000000000000000'];

    $response = $this->postJson(ERP_BASE.'/tickets', $request)->assertCreated()->assertHeader('X-Request-Id');

    $expected = json_decode(file_get_contents(__DIR__.'/fixtures/open_ticket_response.json'), true);
    expect(array_keys($response->json('ticket')))->toBe(array_keys($expected['ticket']));

    $ticket = Ticket::query()->where('public_id', $response->json('ticket.public_id'))->firstOrFail();
    expect($ticket->license_id)->toBe($license->getKey())
        ->and($ticket->channel->value)->toBe('erp')
        ->and($ticket->customer_id)->toBe($license->customer_id)
        ->and($ticket->reported_domain)->toBe($activation->domain)
        ->and($ticket->reported_version)->toBe('1.4.2')
        ->and($ticket->priority)->toBe(TicketPriority::High);

    // Tanılama iç nota yazılır; beyaz liste dışı alan atılır.
    $note = SupportMessage::query()->where('ticket_id', $ticket->getKey())->where('kind', MessageKind::Note->value)->firstOrFail();
    expect($note->body_text)->toContain('PDF_RENDER_FAILED', 'inventory, finance')->not->toContain('must-be-dropped');
});

it('is idempotent per license', function () {
    [, , $auth] = erpLicense();
    [, , $other] = erpLicense();

    $first = erpOpen($auth, ['idempotency_key' => 'same-key'])->assertCreated();
    $again = erpOpen($auth, ['idempotency_key' => 'same-key'])->assertOk();
    $foreign = erpOpen($other, ['idempotency_key' => 'same-key'])->assertCreated();

    expect($again->json('ticket.public_id'))->toBe($first->json('ticket.public_id'))
        ->and($foreign->json('ticket.public_id'))->not->toBe($first->json('ticket.public_id'))
        ->and(Ticket::query()->count())->toBe(2);
});

it('downgrades urgent priority to high', function () {
    [, , $auth] = erpLicense();

    $id = erpOpen($auth, ['priority' => 'urgent'])->assertCreated()->json('ticket.public_id');

    expect(Ticket::query()->where('public_id', $id)->firstOrFail()->priority)->toBe(TicketPriority::High);
});

it('rejects unknown, suspended, expired, revoked and unbound licenses with the same body', function () {
    [$license, $activation, $auth] = erpLicense();
    $reference = erpOpen(['key' => 'not-a-real-key', 'domain' => $activation->domain])->assertForbidden()->json();

    // Sözleşme fikstürü: hata gövdesinin biçimi ve kodu sabittir.
    $fixture = json_decode((string) file_get_contents(__DIR__.'/fixtures/error_response.json'), true);

    expect($reference['error']['code'])->toBe('license_not_entitled')
        ->and(array_keys($reference['error']))->toBe(array_keys($fixture['error']))
        ->and($reference['error']['code'])->toBe($fixture['error']['code']);

    $cases = [
        'wrong domain' => [...$auth, 'domain' => 'other.example.test'],
        'suspended' => (function () {
            [$l, $a, $x] = erpLicense();
            $l->forceFill(['status' => LicenseStatus::Suspended])->save();

            return $x;
        })(),
        'revoked' => (function () {
            [$l, $a, $x] = erpLicense();
            $l->forceFill(['status' => LicenseStatus::Revoked])->save();

            return $x;
        })(),
        'expired' => (function () {
            [$l, $a, $x] = erpLicense();
            $l->forceFill(['expires_at' => now()->subDay()])->save();

            return $x;
        })(),
        'released binding' => (function () {
            [$l, $a, $x] = erpLicense();
            $a->forceFill(['status' => ActivationStatus::Released])->save();

            return $x;
        })(),
    ];

    foreach ($cases as $label => $credentials) {
        $body = erpOpen($credentials)->assertForbidden()->json();
        expect($body['error'])->toBe($reference['error'], $label);
    }

    expect(Ticket::query()->count())->toBe(0);
});

it('lists only the tickets of the calling license', function () {
    [$license, , $auth] = erpLicense();
    [, , $other] = erpLicense();

    $mine = erpOpen($auth)->json('ticket.public_id');
    erpOpen($other)->assertCreated();

    $response = $this->postJson(ERP_BASE.'/tickets/status', $auth)->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.public_id'))->toBe($mine)
        ->and(array_keys($response->json('data.0')))->toBe(['public_id', 'ticket_no', 'subject', 'status', 'updated_at', 'status_url']);
});

it('denies access to another license ticket exactly like a missing one', function () {
    [, , $auth] = erpLicense();
    [, , $other] = erpLicense();
    $foreign = erpOpen($other)->json('ticket.public_id');

    $replyForeign = $this->postJson(ERP_BASE.'/tickets/'.$foreign.'/replies', [...$auth, 'message' => 'hi']);
    $replyMissing = $this->postJson(ERP_BASE.'/tickets/01JH0000000000000000000000/replies', [...$auth, 'message' => 'hi']);
    $listForeign = $this->postJson(ERP_BASE.'/tickets/'.$foreign.'/messages', $auth);

    $replyForeign->assertNotFound();
    expect($replyForeign->json('error'))->toBe($replyMissing->json('error'));
    $listForeign->assertNotFound();
    expect(Ticket::query()->where('public_id', $foreign)->firstOrFail()->message_count)->toBe(1);
});

it('adds a reply to an open ticket and opens a follow-up for a closed one', function () {
    [$license, , $auth] = erpLicense();
    $id = erpOpen($auth)->json('ticket.public_id');

    $reply = $this->postJson(ERP_BASE.'/tickets/'.$id.'/replies', [...$auth, 'message' => 'Ek bilgi: surum 1.4.2'])->assertCreated();
    expect($reply->json('follow_up'))->toBeFalse()->and($reply->json('ticket.public_id'))->toBe($id)->and($reply->json('message.from'))->toBe('you');

    $ticket = Ticket::query()->where('public_id', $id)->firstOrFail();
    expect($ticket->message_count)->toBe(2);

    $agent = SupportTestHelpers::agentIn($ticket->queue);
    $service = app(TicketService::class);
    $service->changeStatus($ticket, TicketStatus::Open, $agent);
    $service->resolve($ticket->refresh(), $agent);
    $service->close($ticket->refresh(), $agent);

    $followUp = $this->postJson(ERP_BASE.'/tickets/'.$id.'/replies', [...$auth, 'message' => 'Sorun tekrar etti'])->assertCreated();

    expect($followUp->json('follow_up'))->toBeTrue()->and($followUp->json('ticket.public_id'))->not->toBe($id);
    expect(Ticket::query()->where('public_id', $followUp->json('ticket.public_id'))->firstOrFail()->license_id)->toBe($license->getKey());
});

it('returns only customer-visible messages without author identities or internal notes', function () {
    [, , $auth] = erpLicense();
    $id = erpOpen($auth)->json('ticket.public_id');
    $ticket = Ticket::query()->where('public_id', $id)->firstOrFail();
    $agent = SupportTestHelpers::agentIn($ticket->queue);

    $service = app(TicketService::class);
    $service->addNote($ticket, 'INTERNAL-ONLY-NOTE', $agent);
    $service->reply($ticket->refresh(), new MessageData(body: 'Merhaba, inceliyoruz.'), $agent);

    $response = $this->postJson(ERP_BASE.'/tickets/'.$id.'/messages', $auth)->assertOk();

    expect($response->json('data'))->toHaveCount(2)
        ->and(collect($response->json('data'))->pluck('from')->all())->toBe(['you', 'support'])
        ->and($response->getContent())->not->toContain('INTERNAL-ONLY-NOTE')
        ->not->toContain($agent->name)->not->toContain($agent->email)
        ->not->toContain('assignee')->not->toContain('queue');
    expect($response->json('next_after'))->toBeNull();
});

it('paginates the conversation with the after cursor', function () {
    config(['support.erp.page_size' => 2]);
    [, , $auth] = erpLicense();
    $id = erpOpen($auth)->json('ticket.public_id');

    foreach (['b', 'c', 'd'] as $text) {
        $this->postJson(ERP_BASE.'/tickets/'.$id.'/replies', [...$auth, 'message' => $text])->assertCreated();
    }

    $first = $this->postJson(ERP_BASE.'/tickets/'.$id.'/messages', $auth)->assertOk();
    expect($first->json('data'))->toHaveCount(2)->and($first->json('next_after'))->not->toBeNull();

    $second = $this->postJson(ERP_BASE.'/tickets/'.$id.'/messages', [...$auth, 'after' => $first->json('next_after')])->assertOk();
    expect($second->json('data'))->toHaveCount(2)->and(collect($second->json('data'))->pluck('body')->all())->toBe(['c', 'd']);
    expect($second->json('next_after'))->toBeNull();

    $this->postJson(ERP_BASE.'/tickets/'.$id.'/messages', [...$auth, 'after' => '01JH0000000000000000000000'])->assertUnprocessable();
});

it('validates input and never echoes the key or domain', function () {
    [, , $auth] = erpLicense();

    $response = erpOpen($auth, ['subject' => str_repeat('x', 201), 'contact_email' => 'nope', 'priority' => 'critical'])->assertUnprocessable();

    expect($response->json('error.code'))->toBe('validation_failed')
        ->and($response->json('error.fields'))->toEqualCanonicalizing(['subject', 'contact_email', 'priority'])
        ->and($response->getContent())->not->toContain($auth['key'])->not->toContain($auth['domain']);

    erpOpen($auth, ['message' => str_repeat('x', 10001)])->assertUnprocessable();
    $this->postJson(ERP_BASE.'/tickets', [])->assertUnprocessable();
});

it('enforces json-only, body size and well-formed objects', function () {
    [, , $auth] = erpLicense();

    $this->post(ERP_BASE.'/tickets', $auth)->assertStatus(415)->assertJsonPath('error.code', 'unsupported_media_type');
    $this->call('POST', ERP_BASE.'/tickets', [], [], [], ['CONTENT_TYPE' => 'application/json'], '[1,2]')->assertStatus(400);
    $this->call('POST', ERP_BASE.'/tickets', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{broken')->assertStatus(400);
    $this->call('POST', ERP_BASE.'/tickets', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([...$auth, 'message' => str_repeat('a', 70000)]))->assertStatus(413);
});

it('rejects plain http when https is required', function () {
    config(['support.erp.require_https' => true]);
    [, , $auth] = erpLicense();

    erpOpen($auth)->assertStatus(400)->assertJsonPath('error.code', 'https_required');
    $this->postJson('https://localhost'.ERP_BASE.'/tickets/status', $auth)->assertOk();
});

it('rate limits new tickets per license with Retry-After', function () {
    config(['support.erp.limits.new_ticket_per_license_hour' => 2]);
    [, , $auth] = erpLicense();
    [, , $other] = erpLicense();

    erpOpen($auth)->assertCreated();
    erpOpen($auth)->assertCreated();
    erpOpen($auth)->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('error.code', 'rate_limited');

    // Başka lisans etkilenmez.
    erpOpen($other)->assertCreated();
});

it('rate limits per IP and brakes repeated invalid keys', function () {
    config(['support.erp.limits.invalid_per_ip_per_minute' => 3]);

    foreach (range(1, 3) as $ignored) {
        erpOpen(['key' => 'bad-key', 'domain' => 'x.example.test'])->assertForbidden();
    }

    erpOpen(['key' => 'bad-key', 'domain' => 'x.example.test'])->assertStatus(429);

    RateLimiter::clear('support-erp:invalid:127.0.0.1');
    RateLimiter::clear('support-erp:ip:127.0.0.1');
    config(['support.erp.limits.per_ip_per_minute' => 2]);
    [, , $auth] = erpLicense();
    $this->postJson(ERP_BASE.'/tickets/status', $auth)->assertOk();
    $this->postJson(ERP_BASE.'/tickets/status', $auth)->assertOk();
    $this->postJson(ERP_BASE.'/tickets/status', $auth)->assertStatus(429);
});

it('does not expose GET on the endpoints', function () {
    expect($this->getJson(ERP_BASE.'/tickets')->status())->toBeIn([404, 405]);
});
