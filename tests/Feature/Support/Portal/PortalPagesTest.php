<?php

use App\Models\Support\CsatResponse;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\CsatService;
use App\Services\Support\TicketService;
use App\Settings\MonitoringSettings;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

/*
| Destek portalı sayfalarının yeni tasarım sistemiyle çizimi: gövde içeriği, çok dillilik, dizinleme/önbellek başlıkları ve
| müşteriye gösterilmemesi gerekenler (SLA, iç not). Erişim ve sızıntı davranışı `TicketPortalAccessTest`te sınanır.
*/

beforeEach(function () {
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
});

afterEach(fn () => Carbon::setTestNow());

it('renders the home page with both forms and never lets it be cached or indexed', function () {
    $response = $this->get(route('support.portal.home', ['lang' => 'en']))->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Support Center')
        ->assertSee('Open a Support Request')
        ->assertSee('Find My Requests');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->getContent())->toContain('wire:id')
        ->and($response->getContent())->toContain('name="robots"');
});

it('renders the home page in every supported language', function (string $locale, string $title) {
    $this->get(route('support.portal.home', ['lang' => $locale]))
        ->assertOk()
        ->assertSee($title)
        ->assertSee('<html lang="'.$locale.'"', false);
})->with([
    ['tr', 'Destek Merkezi'],
    ['en', 'Support Center'],
    ['de', 'Support-Center'],
    ['fr', 'Centre d’assistance'],
    ['nl', 'Supportcentrum'],
]);

it('links to the status page only while it is public', function () {
    $this->get(route('support.portal.home', ['lang' => 'en']))->assertDontSee(route('status.show', ['lang' => 'en']), false);

    $settings = app(MonitoringSettings::class);
    $settings->enabled = true;
    $settings->public_status_enabled = true;
    $settings->save();

    $this->get(route('support.portal.home', ['lang' => 'en']))->assertSee(route('status.show', ['lang' => 'en']), false);
});

it('shows the ticket number on the received page only for a real ticket', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();

    $this->get(route('support.portal.received', ['ref' => $ticket->public_id, 'lang' => 'en']))
        ->assertOk()
        ->assertSee($ticket->ticket_no)
        ->assertSee('Request Received');

    $this->get(route('support.portal.received', ['ref' => '01JXXXXXXXXXXXXXXXXXXXXXXX', 'lang' => 'en']))
        ->assertOk()
        ->assertDontSee($ticket->ticket_no);
});

it('lists the visitor tickets with a localized status and no internal fields', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => 'Benim talebim']);
    $lookup = app(AccessTokenService::class)->issueLookup('ada@example.com');

    $page = PortalTestHelpers::follow($this, route('support.portal.tickets', ['token' => $lookup, 'lang' => 'en']));

    $page->assertOk()
        ->assertSee('Benim talebim')
        ->assertSee($ticket->ticket_no)
        ->assertSee(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]), false)
        ->assertDontSee('SLA');
});

it('renders the ticket page with the conversation, a reply form and no SLA information', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => 'Lisans etkinleştirilemiyor']);

    $page = PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw).'&lang=en');

    $page->assertOk()
        ->assertSee('Lisans etkinleştirilemiyor')
        ->assertSee('Etkinleştirme hata veriyor')
        ->assertSee('Write a Reply')
        ->assertSee($ticket->ticket_no)
        ->assertDontSee('SLA')
        ->assertDontSee('first_response');
});

it('renders the forbidden page with the lookup form instead of an empty response', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();

    $this->get(route('support.portal.ticket', ['ticketRef' => $ticket->public_id, 'token' => 'invalid', 'lang' => 'en']))
        ->assertForbidden()
        ->assertSee('This Link Cannot Be Opened')
        ->assertSee('Find My Requests')
        ->assertDontSee($ticket->ticket_no);
});

it('keeps the livewire script allowance to the pages that render livewire', function () {
    $home = $this->get(route('support.portal.home'));
    $csat = $this->get(route('support.portal.csat', ['token' => str_repeat('q', 64)]));

    expect($home->headers->get('Content-Security-Policy') ?? $home->headers->get('Content-Security-Policy-Report-Only'))->toContain("'unsafe-eval'")
        ->and($csat->headers->get('Content-Security-Policy') ?? $csat->headers->get('Content-Security-Policy-Report-Only'))->not->toContain("'unsafe-eval'");
});

it('renders the satisfaction survey as plain radios without script', function () {
    $raw = app(CsatService::class)->issue(PortalTestHelpers::ticketWithToken()[0]);

    $page = $this->get(route('support.portal.csat', ['token' => $raw, 'rating' => 4, 'lang' => 'en']))->assertOk();

    $page->assertSee('Satisfaction Survey')
        ->assertSee('name="rating"', false)
        ->assertSee('name="comment"', false)
        ->assertSee('maxlength="'.CsatService::COMMENT_MAX_LENGTH.'"', false);

    expect(substr_count($page->getContent(), 'type="radio"'))->toBe(5)
        ->and($page->getContent())->toContain('checked');
});

it('thanks an answered survey and answers an unknown token with a not found page', function () {
    $service = app(CsatService::class);
    $raw = $service->issue(PortalTestHelpers::ticketWithToken()[0]);
    $service->submit(CsatResponse::query()->sole(), 5, 'Harika');

    $this->get(route('support.portal.csat', ['token' => $raw, 'lang' => 'en']))->assertOk()->assertSee('Thank You');
    $this->get(route('support.portal.csat', ['token' => str_repeat('z', 64), 'lang' => 'en']))->assertNotFound()->assertSee('Link Not Valid');
});

it('does not show internal notes to the customer', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    app(TicketService::class)->addNote($ticket, 'GIZLI-IC-NOT', SupportTestHelpers::agentIn($this->queue));

    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw))->assertOk()->assertDontSee('GIZLI-IC-NOT');
});

it('hides spam tickets from the received page', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    Ticket::query()->whereKey($ticket->getKey())->update(['is_spam' => true]);

    $this->get(route('support.portal.received', ['ref' => $ticket->public_id]))->assertOk()->assertDontSee($ticket->ticket_no);
});
