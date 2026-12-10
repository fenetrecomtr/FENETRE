<?php

use App\Models\Support\Ticket;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    // Ekler gerçek diske yazılmaz; geliştirme dosyalarıyla çakışma olmaz.
    Storage::fake(config('support.disk'));
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
});

afterEach(fn () => Carbon::setTestNow());

it('shows the ticket conversation with hardened headers', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();

    $response = PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw));

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('answers every failure with the same forbidden page', function (string $case) {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    [$other, $otherRaw] = PortalTestHelpers::ticketWithToken('bob@example.com');
    $tokens = app(AccessTokenService::class);

    $url = match ($case) {
        'wrong token' => PortalTestHelpers::ticketUrl($ticket, str_repeat('x', 64)),
        'missing token' => PortalTestHelpers::ticketUrl($ticket, null),
        'other ticket token' => PortalTestHelpers::ticketUrl($ticket, $otherRaw),
        'unknown ticket' => route('support.portal.ticket', ['ticketRef' => '01JXXXXXXXXXXXXXXXXXXXXXXX', 'token' => $raw]),
        'malformed ref' => route('support.portal.ticket', ['ticketRef' => 'not-a-ulid', 'token' => $raw]),
        'revoked' => (function () use ($tokens, $ticket, $raw) {
            $tokens->revokeForTicket($ticket);

            return PortalTestHelpers::ticketUrl($ticket, $raw);
        })(),
        'expired' => (function () use ($ticket, $raw) {
            Carbon::setTestNow(now()->addDays(config('support.portal.token_ttl_days'))->addHour());

            return PortalTestHelpers::ticketUrl($ticket, $raw);
        })(),
    };

    $this->get($url)->assertForbidden()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['wrong token', 'missing token', 'other ticket token', 'unknown ticket', 'malformed ref', 'revoked', 'expired']);

it('hides spam tickets behind the same forbidden page', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    Ticket::query()->whereKey($ticket->getKey())->update(['is_spam' => true]);

    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw))->assertForbidden();
});

it('lists only the tickets of the lookup token owner', function () {
    [$mine] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => 'Benim talebim']);
    PortalTestHelpers::ticketWithToken('bob@example.com', ['subject' => 'Baskasinin talebi']);
    $lookup = app(AccessTokenService::class)->issueLookup('ada@example.com');

    PortalTestHelpers::follow($this, route('support.portal.tickets', ['token' => $lookup]))
        ->assertOk()
        ->assertSee('Benim talebim')
        ->assertDontSee('Baskasinin talebi');

    $this->get(route('support.portal.tickets', ['token' => 'nope']))->assertForbidden();
    PortalTestHelpers::follow($this, route('support.portal.ticket', ['ticketRef' => $mine->public_id, 'token' => $lookup]))->assertOk();
});

it('does not let a ticket token act as a lookup token', function () {
    [, $raw] = PortalTestHelpers::ticketWithToken();

    $this->get(route('support.portal.tickets', ['token' => $raw]))->assertForbidden();
});

it('serves attachments only to a token that owns the ticket', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    [$bobTicket, $otherRaw] = PortalTestHelpers::ticketWithToken('bob@example.com');
    $message = $ticket->messages()->first();
    $media = $message->addMediaFromString('%PDF-1.4 sample')->usingFileName('rapor.pdf')->toMediaCollection('attachments');

    // Çerezsiz istek ve başkasının jetonuyla kurulan oturum eke erişemez.
    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))->assertNotFound();
    PortalTestHelpers::follow($this, route('support.portal.ticket', ['ticketRef' => $bobTicket->public_id, 'token' => $otherRaw]));
    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))->assertNotFound();

    // Jeton adreste taşınmaz; ekin sahibi talebin sayfası çerezi kurduktan sonra indirme açılır.
    $this->get(route('support.portal.attachment', ['media' => $media->uuid, 'token' => $raw]))->assertNotFound();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw));

    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', 'sandbox')
        ->assertDownload('rapor.pdf');
});

it('does not serve attachments of internal notes', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    $agent = SupportTestHelpers::agentIn($this->queue);
    $note = app(TicketService::class)->addNote($ticket, 'ic not', $agent);
    $media = $note->addMediaFromString('gizli')->usingFileName('gizli.txt')->toMediaCollection('attachments');

    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw));
    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))->assertNotFound();
});

it('throttles repeated portal requests per IP', function () {
    config(['support.rate_limits.portal_per_minute' => 3]);
    [$ticket] = PortalTestHelpers::ticketWithToken();

    foreach (range(1, 3) as $i) {
        PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, str_repeat('z', 64)))->assertForbidden();
    }

    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, str_repeat('z', 64)))->assertStatus(429);
});
