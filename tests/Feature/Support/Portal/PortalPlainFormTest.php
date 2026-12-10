<?php

use App\Jobs\Support\SendLookupLink;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\AccessTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;
use Tests\TestCase;

/*
| Destek formlarının betiksiz (düz POST) yedeği: Livewire ile aynı doğrulama, yetki, hız sınırı, tuzak alan, doğrulama ve servis.
*/

beforeEach(function () {
    // Ekler gerçek diske yazılmaz; geliştirme dosyalarıyla çakışma olmaz.
    Storage::fake(config('support.disk'));
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
    // Üretim ortamı denemesi güvenilir ana makine listesini doldurur; liste süreçte kalır ve sonraki testleri etkiler.
    Request::setTrustedHosts([]);
});

/** Sayfadaki betiksiz yedeğin gizli alanları (kapalı form damgası) `noscript` içinden okunur. */
function plainStamp(string $html, string $action): string
{
    preg_match('/<form[^>]*action="'.preg_quote($action, '/').'".*?<\/form>/s', $html, $form);
    preg_match('/name="_form" value="([^"]+)"/', $form[0] ?? '', $match);

    return html_entity_decode($match[1] ?? '');
}

/** Ana sayfayı açar, damgayı alır ve "yeterince bekler". */
function openPlainForm(TestCase $test, string $action, int $waitSeconds = 10): string
{
    $stamp = plainStamp($test->get(route('support.portal.home'))->assertOk()->getContent(), $action);
    Carbon::setTestNow(now()->addSeconds($waitSeconds));

    return $stamp;
}

/** @return array<string, mixed> */
function ticketPayload(string $stamp, array $overrides = []): array
{
    return [
        '_form' => $stamp,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'type' => 'question',
        'subject' => 'Lisans etkinleştirme hatası',
        'body' => "Etkinleştirme sırasında hata alıyorum.\r\nYardımcı olur musunuz?",
        'domain' => '',
        'licenseKey' => '',
        'consent' => '1',
        'website' => '',
        ...$overrides,
    ];
}

function postTicket(TestCase $test, array $overrides = [], int $waitSeconds = 10): TestResponse
{
    $stamp = openPlainForm($test, route('support.portal.tickets.store'), $waitSeconds);

    return $test->from(route('support.portal.home'))->post(route('support.portal.tickets.store'), ticketPayload($stamp, $overrides));
}

function enablePlainTurnstile(): void
{
    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret-key']);
}

it('renders the support forms so they can be posted without script', function (string $locale) {
    $html = $this->get(route('support.portal.home', ['lang' => $locale]))->assertOk()->getContent();

    expect($html)->toContain('action="'.route('support.portal.tickets.store').'"')
        ->toContain('action="'.route('support.portal.lookup.store').'"')
        ->toContain('enctype="multipart/form-data"')
        ->not->toContain('data-requires-script');

    foreach (['name="name"', 'name="email"', 'name="type"', 'name="subject"', 'name="body"', 'name="domain"', 'name="licenseKey"', 'name="attachments[]"', 'name="consent"', 'name="website"'] as $field) {
        expect($html)->toContain($field);
    }

    // Betiksiz düğme ve CSRF/damga yalnız `noscript` içindedir; betikli sayfada tek gönderim yolu Livewire'dır.
    preg_match_all('/<noscript>.*?<\/noscript>/s', $html, $blocks);
    $scriptless = implode('', $blocks[0]);

    expect(substr_count($scriptless, 'type="submit"'))->toBe(2)
        ->and(substr_count($scriptless, 'name="_token"'))->toBe(2)
        ->and(substr_count($scriptless, 'name="_form"'))->toBe(2)
        ->and(preg_replace('/<noscript>.*?<\/noscript>/s', '', $html))->not->toContain('name="_form"');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('opens a ticket from a plain post and redirects to the confirmation page', function () {
    $response = postTicket($this);
    $ticket = Ticket::query()->sole();

    $response->assertRedirect(route('support.portal.received', ['ref' => $ticket->public_id]));
    expect($ticket->channel->value)->toBe('web_form')
        ->and($ticket->requester_email)->toBe('ada@example.com')
        ->and($ticket->messages()->sole()->body_text)->toBe("Etkinleştirme sırasında hata alıyorum.\nYardımcı olur musunuz?");
});

it('stores attachments from a plain post and reports rejected files', function () {
    postTicket($this, ['attachments' => [
        UploadedFile::fake()->createWithContent('log.txt', 'satir'),
        UploadedFile::fake()->createWithContent('run.exe', 'MZ'),
    ]])->assertRedirect()->assertSessionHas('support_rejected_attachments', fn (array $rows) => count($rows) === 1 && str_starts_with($rows[0], 'run.exe'));

    expect(Ticket::query()->sole()->messages()->sole()->getMedia('attachments'))->toHaveCount(1);
});

it('creates one ticket when the same plain form is posted twice', function () {
    $stamp = openPlainForm($this, route('support.portal.tickets.store'));

    $this->post(route('support.portal.tickets.store'), ticketPayload($stamp))->assertRedirect();
    $this->post(route('support.portal.tickets.store'), ticketPayload($stamp))->assertRedirect();

    expect(Ticket::query()->count())->toBe(1);
});

it('returns validation errors to the form and keeps what was typed', function () {
    $response = postTicket($this, ['email' => 'bozuk', 'consent' => null]);

    $response->assertRedirect(route('support.portal.home').'#support-form-title');
    $html = $this->get(route('support.portal.home'))->assertOk()->getContent();

    expect($html)->toContain('href="#support-email"')->toContain('href="#support-consent"')
        ->toContain('value="Ada Lovelace"')->toContain('value="bozuk"')
        ->toContain('Etkinleştirme sırasında hata alıyorum.')
        ->toContain('<title>'.__('ds_primitives.error_prefix'))
        ->and(Ticket::query()->count())->toBe(0);

    // Hata ve değerler tek seferliktir.
    expect($this->get(route('support.portal.home'))->getContent())->not->toContain('value="Ada Lovelace"');
});

it('rejects a plain post that arrives too fast or without a genuine stamp', function () {
    postTicket($this, waitSeconds: 0)->assertRedirect(route('support.portal.home').'#support-form-title');
    $this->get(route('support.portal.home'))->assertSee(__('support_portal.form.errors.too_fast'));

    $this->post(route('support.portal.tickets.store'), ticketPayload('forged'))->assertRedirect();

    expect(Ticket::query()->count())->toBe(0);
});

it('silently swallows a plain post that fills the honeypot', function () {
    postTicket($this, ['website' => 'https://spam.example'])->assertRedirect(route('support.portal.received'));

    expect(Ticket::query()->count())->toBe(0);
});

it('shares the portal rate limit with plain posts', function () {
    config(['support.portal.limits.contact_per_email_hour' => 1]);

    postTicket($this)->assertRedirect();
    postTicket($this)->assertRedirect(route('support.portal.home').'#support-form-title');
    $this->get(route('support.portal.home'))->assertSee(__('support_portal.form.errors.rate_limited'));

    expect(Ticket::query()->count())->toBe(1);
});

it('protects every plain post route with the web group and a request throttle', function (string $route) {
    $middleware = app('router')->getRoutes()->getByName($route)->gatherMiddleware();

    expect($middleware)->toContain('web', 'throttle:support-portal');
})->with(['support.portal.tickets.store', 'support.portal.lookup.store', 'support.portal.reply', 'support.portal.resolve']);

it('refuses a plain post without a CSRF token', function () {
    $this->app['env'] = 'production';

    $this->post(route('support.portal.tickets.store'), ticketPayload('x'))->assertStatus(419);

    expect(Ticket::query()->count())->toBe(0);
});

it('keeps only the clear script message when bot verification is on', function (string $locale) {
    enablePlainTurnstile();
    $html = $this->get(route('support.portal.home', ['lang' => $locale]))->getContent();

    expect(substr_count($html, 'data-requires-script'))->toBe(2)
        ->and($html)->not->toContain('name="_form"')
        ->toContain(e(__('site_support_status.support.home.form.noscript', [], $locale)))
        ->toContain(e(__('site_support_status.support.home.lookup.noscript', [], $locale)));
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('does not let a plain post bypass bot verification', function () {
    $stamp = openPlainForm($this, route('support.portal.tickets.store'));
    enablePlainTurnstile();
    Http::fake();
    Queue::fake();

    $this->post(route('support.portal.tickets.store'), ticketPayload($stamp))->assertRedirect();
    $this->post(route('support.portal.lookup.store'), ['_form' => $stamp, 'email' => 'ada@example.com'])->assertRedirect();

    expect(Ticket::query()->count())->toBe(0);
    Queue::assertNotPushed(SendLookupLink::class);
});

it('offers no plain fallback when verification is required but not configured', function () {
    config(['support.portal.require_turnstile' => true]);

    expect($this->get(route('support.portal.home'))->getContent())->not->toContain('name="_form"')
        ->toContain(e(__('support_portal.form.errors.unavailable')));
});

it('queues the lookup link from a plain post and shows the same confirmation', function () {
    Queue::fake();
    $stamp = openPlainForm($this, route('support.portal.lookup.store'));

    $this->post(route('support.portal.lookup.store'), ['_form' => $stamp, 'email' => 'ADA@example.com', 'website' => ''])
        ->assertRedirect(route('support.portal.home').'#support-lookup-title');

    Queue::assertPushed(SendLookupLink::class, 1);
    $this->get(route('support.portal.home'))->assertSee(__('site_support_status.support.home.lookup.sent', ['hours' => config('support.portal.lookup_ttl_hours')]));
});

it('answers a trapped lookup the same way without sending, and reports an invalid address', function () {
    Queue::fake();
    $stamp = openPlainForm($this, route('support.portal.lookup.store'));

    $this->post(route('support.portal.lookup.store'), ['_form' => $stamp, 'email' => 'ada@example.com', 'website' => 'x'])->assertRedirect();
    Queue::assertNothingPushed();

    $this->post(route('support.portal.lookup.store'), ['_form' => $stamp, 'email' => 'bozuk'])->assertRedirect();
    $this->get(route('support.portal.home'))->assertSee('href="#support-lookup-email"', false)->assertSee('value="bozuk"', false);
});

it('adds a reply from a plain post using the ticket cookie', function () {
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();
    $page = PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token))->assertOk()->getContent();
    $action = route('support.portal.reply', ['ticketRef' => $ticket->public_id]);

    expect($page)->toContain('action="'.$action.'"')->toContain('name="body"')
        ->toContain('action="'.route('support.portal.resolve', ['ticketRef' => $ticket->public_id]).'"')
        ->not->toContain('data-requires-script');

    $this->post($action, ['body' => 'Hata hâlâ devam ediyor.', 'attachments' => [UploadedFile::fake()->createWithContent('log.txt', 'satir')]])
        ->assertRedirect(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]).'#support-reply-title');

    $message = $ticket->refresh()->messages()->reorder('id', 'desc')->first();
    expect($message->body_text)->toBe('Hata hâlâ devam ediyor.')->and($message->getMedia('attachments'))->toHaveCount(1);

    $this->get(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]))->assertSee(__('site_support_status.support.ticket.reply.sent'));
});

it('validates and rate limits plain replies', function () {
    config(['support.portal.limits.reply_per_ticket_hour' => 1]);
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token));
    $action = route('support.portal.reply', ['ticketRef' => $ticket->public_id]);
    $page = route('support.portal.ticket', ['ticketRef' => $ticket->public_id]);

    $this->post($action, ['body' => ''])->assertRedirect($page.'#support-reply-title');
    $this->get($page)->assertSee('href="#support-reply-body"', false);

    $this->post($action, ['body' => 'Birinci yanıt']);
    $this->post($action, ['body' => 'İkinci yanıt']);
    $this->get($page)->assertSee(__('support_portal.form.errors.rate_limited'))->assertSee('İkinci yanıt');

    expect($ticket->refresh()->message_count)->toBe(2);
});

it('refuses plain replies and resolving without access to the ticket', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    [$other, $otherToken] = PortalTestHelpers::ticketWithToken('bob@example.com');

    $this->post(route('support.portal.reply', ['ticketRef' => $ticket->public_id]), ['body' => 'Merhaba'])->assertForbidden();

    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($other, $otherToken));
    $this->withCookie('support_ticket_'.strtolower($ticket->public_id), $otherToken)
        ->post(route('support.portal.resolve', ['ticketRef' => $ticket->public_id]))->assertForbidden();

    expect($ticket->refresh()->message_count)->toBe(1)->and($ticket->status->value)->not->toBe('resolved');
});

it('stops a revoked link from replying', function () {
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token));
    app(AccessTokenService::class)->revokeForTicket($ticket);

    $this->post(route('support.portal.reply', ['ticketRef' => $ticket->public_id]), ['body' => 'Merhaba'])->assertForbidden();

    expect($ticket->refresh()->message_count)->toBe(1);
});

it('marks a ticket resolved from a plain post', function () {
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token));

    $this->post(route('support.portal.resolve', ['ticketRef' => $ticket->public_id]))->assertRedirect();

    expect($ticket->refresh()->status->value)->toBe('resolved');
});
