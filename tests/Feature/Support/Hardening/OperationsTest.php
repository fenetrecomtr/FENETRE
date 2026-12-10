<?php

use App\Enums\Support\InboundOutcome;
use App\Jobs\Support\SendLookupLink;
use App\Livewire\Support\LookupForm;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Support\BlockedSender;
use App\Models\Support\InboundEmail;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Inbound\InboundEmailProcessor;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\SpamGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

afterEach(fn () => Carbon::setTestNow());

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
});

it('exchanges the e-mailed token for an HttpOnly cookie and strips it from the URL', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();

    $response = $this->get(PortalTestHelpers::ticketUrl($ticket, $raw).'&lang=en');

    $response->assertRedirect(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]).'?lang=en');
    expect($response->headers->get('Location'))->not->toContain($raw);

    $cookie = collect($response->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'support_ticket_'));
    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getPath())->toBe('/support')
        ->and($cookie->getSameSite())->toBe('lax');

    // Çerezsiz, jetonsuz adres açılmaz; çerezle açılır ve sayfa jeton taşımaz.
    $this->get(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]))->assertForbidden();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw))->assertOk()->assertDontSee('?token=', false);
});

it('rejects an invalid token without setting a cookie', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();

    $response = $this->get(PortalTestHelpers::ticketUrl($ticket, str_repeat('a', 64)));

    $response->assertForbidden();
    expect(collect($response->headers->getCookies())->filter(fn ($cookie) => str_starts_with($cookie->getName(), 'support_'))->all())->toBe([]);
});

it('revokes the portal session when the links are revoked', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw))->assertOk();

    app(AccessTokenService::class)->revokeForTicket($ticket);

    $this->get(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]))->assertForbidden();
});

it('queues the lookup mail for every address so response time does not reveal registration', function () {
    PortalTestHelpers::ticketWithToken('ada@example.com');
    Queue::fake();
    Carbon::setTestNow('2026-12-07 07:00:00');

    foreach (['ada@example.com', 'nobody@example.com'] as $email) {
        $form = Livewire::test(LookupForm::class)->set('email', $email);
        Carbon::setTestNow(now()->addSeconds(10));
        $form->call('submit')->assertSet('sent', true);
    }

    Queue::assertPushed(SendLookupLink::class, 2);
    Carbon::setTestNow();
});

it('blocks subdomains of a blocked domain but not look-alike domains', function () {
    (new BlockedSender)->forceFill(['type' => 'domain', 'value' => 'spam.example'])->save();
    $guard = app(SpamGuard::class);

    expect($guard->isBlocked('a@spam.example'))->toBeTrue()
        ->and($guard->isBlocked('a@mail.spam.example'))->toBeTrue()
        ->and($guard->isBlocked('a@deep.mail.spam.example'))->toBeTrue()
        ->and($guard->isBlocked('a@notspam.example'))->toBeFalse()
        ->and($guard->isBlocked('a@example'))->toBeFalse();
});

it('raises the flood limit tenfold for authenticated senders and alerts admins when a sender is silenced', function () {
    config(['support.inbound.flood_limit_per_hour' => 2]);
    Carbon::setTestNow('2026-12-03 09:30:00'); // Fikstür iletilerinin `Date` başlığı 09:00'dır; sel penceresi buna göre sayılır.
    $owner = User::factory()->owner()->create();
    $processor = app(InboundEmailProcessor::class);
    $mailbox = Mail::mailbox($this->queue);

    $send = fn (int $n, bool $auth) => $processor->process($mailbox, ($auth ? 'Authentication-Results: mx.desk.example.net; dmarc=pass header.from=customer.example.test'."\r\n" : '').str_replace('plain-1@', 'flood-'.$n.'@', Mail::fixture('plain_new_ticket.eml')))->outcome;

    // Doğrulanmamış: 3. ileti sel sayılır ve yöneticiye bildirim gider.
    expect([$send(1, false), $send(2, false), $send(3, false)])->toBe([InboundOutcome::TicketCreated, InboundOutcome::TicketCreated, InboundOutcome::IgnoredLoop])
        ->and($owner->notifications()->count())->toBe(1);

    InboundEmail::query()->delete();

    // Doğrulanmış: sınır on kattır (1 -> 10); onuncu ileti kabul edilir, on birincisi sel sayılır.
    config(['support.inbound.flood_limit_per_hour' => 1]);
    $outcomes = array_map(fn (int $n): InboundOutcome => $send($n, true), range(10, 20));

    expect(array_slice($outcomes, 0, 10))->each->toBe(InboundOutcome::TicketCreated)
        ->and($outcomes[10])->toBe(InboundOutcome::IgnoredLoop);
});

it('fills the ERP status_url with a working portal link only for newly created tickets', function () {
    $license = License::factory()->create();
    $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => 'erp.customer.example.test']);
    $payload = ['key' => $license->key, 'domain' => $activation->domain, 'subject' => 'PDF olusmuyor', 'message' => 'Fatura PDF olusturma hata veriyor.', 'contact_name' => 'Deniz', 'contact_email' => 'deniz@customer.example.test', 'idempotency_key' => '01JABCDEFGHJKMNPQRSTVWXYZ0'];

    $created = $this->postJson('/api/support/v1/tickets', $payload)->assertCreated();
    $url = $created->json('ticket.status_url');
    $ticket = Ticket::query()->where('public_id', $created->json('ticket.public_id'))->sole();

    expect($url)->toContain('/support/tickets/'.$ticket->public_id.'?token=');
    PortalTestHelpers::follow($this, $url)->assertOk();

    // Tekrarlanan (idempotent) çağrı yeni jeton üretmez ve bağlantı vermez.
    $tokens = $ticket->accessTokens()->count();
    $this->postJson('/api/support/v1/tickets', $payload)->assertOk()->assertJsonPath('ticket.status_url', null);
    expect($ticket->accessTokens()->count())->toBe($tokens);

    $this->postJson('/api/support/v1/tickets/status', ['key' => $license->key, 'domain' => $activation->domain])->assertOk()->assertJsonPath('data.0.status_url', null);
});
