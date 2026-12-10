<?php

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketStatus;
use App\Models\Billing\Payment;
use App\Models\License;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Api\ApiScope;

require_once __DIR__.'/ApiTestHelpers.php';

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->plain = apiToken($this->owner, ApiScope::grantableTo($this->owner));
});

it('never exposes database ids and returns the public ULID as id', function (): void {
    $customer = apiCustomer();

    $response = $this->getJson('/api/v1/customers', apiHeaders($this->plain))->assertOk();

    expect($response->json('data.0.id'))->toBe($customer->public_id)
        ->and($response->json('data.0'))->not->toHaveKey('public_id')
        ->and(array_keys($response->json('data.0')))->not->toContain('notes');
});

it('never returns the license key or its hash in any response', function (): void {
    $license = License::factory()->create();

    $list = $this->getJson('/api/v1/licenses', apiHeaders($this->plain))->assertOk();
    $show = $this->getJson('/api/v1/licenses/'.$license->public_id, apiHeaders($this->plain))->assertOk();

    foreach ([$list->getContent(), $show->getContent()] as $body) {
        expect($body)->not->toContain((string) $license->key)->and($body)->not->toContain($license->key_hash)
            ->and($body)->not->toContain('"key"')->and($body)->not->toContain('key_hash');
    }

    expect($show->json('data.key_hint'))->toBe($license->key_hint);
});

it('returns money as decimal strings', function (): void {
    $payment = Payment::factory()->create(['amount' => '1250.5']);

    $this->getJson('/api/v1/payments/'.$payment->public_id, apiHeaders($this->plain))
        ->assertOk()
        ->assertJsonPath('data.amount', '1250.5000');
});

it('uses cursor pagination and honors per_page', function (): void {
    foreach (range(1, 5) as $i) {
        apiCustomer(['name' => 'Customer '.$i]);
    }

    $first = $this->getJson('/api/v1/customers?per_page=2', apiHeaders($this->plain))->assertOk();
    expect($first->json('data'))->toHaveCount(2)->and($first->json('meta.next_cursor'))->not->toBeNull();

    $second = $this->getJson('/api/v1/customers?per_page=2&cursor='.$first->json('meta.next_cursor'), apiHeaders($this->plain))->assertOk();
    expect($second->json('data.0.id'))->not->toBe($first->json('data.0.id'));
});

it('filters customers and narrows fields', function (): void {
    apiCustomer(['status' => 'passive', 'name' => 'Passive Co']);
    apiCustomer(['status' => 'active', 'name' => 'Active Co']);

    $response = $this->getJson('/api/v1/customers?status=passive&fields=name', apiHeaders($this->plain))->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and(array_keys($response->json('data.0')))->toEqualCanonicalizing(['id', 'name']);
});

it('rejects invalid query parameters with field errors', function (): void {
    $this->getJson('/api/v1/customers?per_page=9999&status=nope', apiHeaders($this->plain))
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonStructure(['errors' => ['per_page', 'status']]);
});

it('adds request id, no-store and ETag headers and answers 304 for a matching ETag', function (): void {
    apiCustomer();

    $first = $this->getJson('/api/v1/customers', apiHeaders($this->plain))->assertOk();
    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeNull()
        ->and($first->headers->get('X-Request-Id'))->not->toBeEmpty()
        ->and($first->headers->get('Cache-Control'))->toContain('no-store');

    $this->getJson('/api/v1/customers', apiHeaders($this->plain, ['If-None-Match' => $etag]))->assertStatus(304);
});

it('returns problem+json 404 for unknown records and unknown paths', function (): void {
    $this->getJson('/api/v1/customers/01ARZ3NDEKTSV4RRFFQ69G5FAV', apiHeaders($this->plain))
        ->assertNotFound()->assertJsonPath('code', 'not_found');

    $this->getJson('/api/v1/nothing-here', apiHeaders($this->plain))->assertNotFound()->assertJsonPath('code', 'not_found');
});

it('answers unknown v1 paths with the same problem body for every method, and a wrong method on a known path with 405', function (): void {
    foreach (['post', 'put', 'patch', 'delete'] as $method) {
        $this->{$method.'Json'}('/api/v1/nothing-here', [], apiHeaders($this->plain))->assertNotFound()->assertJsonPath('code', 'not_found');
    }

    $this->postJson('/api/v1/customers', [], apiHeaders($this->plain))
        ->assertStatus(405)->assertJsonPath('code', 'method_not_allowed')->assertHeader('Allow', 'GET');
});

it('reads tickets and exposes only customer-visible messages', function (): void {
    $ticket = Ticket::factory()->create();
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'body_text' => 'visible']);
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'kind' => MessageKind::Note, 'direction' => MessageDirection::Internal, 'author_type' => MessageAuthorType::Agent, 'body_text' => 'internal-secret']);

    $this->getJson('/api/v1/tickets/'.$ticket->public_id, apiHeaders($this->plain))
        ->assertOk()->assertJsonPath('data.number', $ticket->ticket_no);

    $messages = $this->getJson('/api/v1/tickets/'.$ticket->public_id.'/messages', apiHeaders($this->plain))->assertOk();

    expect($messages->getContent())->toContain('visible')->not->toContain('internal-secret');
});

it('replies to a ticket as the token owner and reports a locked ticket as 409', function (): void {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => 'Hello'], apiHeaders($this->plain))
        ->assertCreated()
        ->assertJsonPath('data.direction', 'outbound')
        ->assertJsonPath('data.body', 'Hello');

    $closed = Ticket::factory()->create(['status' => TicketStatus::Closed]);

    $this->postJson('/api/v1/tickets/'.$closed->public_id.'/replies', ['body' => 'Hello'], apiHeaders($this->plain))
        ->assertStatus(409)->assertJsonPath('code', 'ticket_not_writable');

    $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => ''], apiHeaders($this->plain))->assertStatus(422);
});

it('cannot reply without the reply scope', function (): void {
    $plain = apiToken($this->owner, [ApiScope::TicketsRead]);
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => 'Hi'], apiHeaders($plain))
        ->assertForbidden()->assertJsonPath('required_scope', 'tickets:reply');
});

it('replays an idempotent reply without writing it twice and rejects a changed body', function (): void {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $headers = apiHeaders($this->plain, ['Idempotency-Key' => 'abc-123']);

    $first = $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => 'Once'], $headers)->assertCreated();
    $second = $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => 'Once'], $headers)->assertCreated();

    expect($second->headers->get('Idempotent-Replayed'))->toBe('true')
        ->and($second->json('data.id'))->toBe($first->json('data.id'))
        ->and($ticket->messages()->where('kind', 'reply')->count())->toBe(1);

    $this->postJson('/api/v1/tickets/'.$ticket->public_id.'/replies', ['body' => 'Different'], $headers)
        ->assertStatus(422)->assertJsonPath('code', 'idempotency_key_reused');
});

it('serves the ping endpoint without authentication', function (): void {
    $this->getJson('/api/v1/ping')->assertOk()->assertJsonPath('data.status', 'ok');
});
