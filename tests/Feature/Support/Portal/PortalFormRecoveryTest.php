<?php

use App\Enums\Support\TicketStatus;
use App\Livewire\Support\LookupForm;
use App\Livewire\Support\PortalReplyForm;
use App\Livewire\Support\TicketForm;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\CsatService;
use App\Settings\GeneralSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

/*
| Destek formlarının başarısız gönderim davranışı: hata özeti ve odak sayacı, her ret dalında Turnstile sıfırlama, ek yükleme/kaldırma
| ve destek sayfalarının başlık sözleşmesi (breadcrumb, telefon biçimi).
*/

beforeEach(function () {
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 07:00:00');
    config(['support.portal.require_turnstile' => false, 'api.turnstile.enabled' => false]);
});

afterEach(fn () => Carbon::setTestNow());

/** Geçerli değerlerle doldurulmuş talep formu; `$wait` saniye sonra gönderilir. */
function sendTicket(Testable $component, array $values = [], int $wait = 10): Testable
{
    $component->set([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'subject' => 'Lisans etkinleştirme hatası',
        'body' => 'Etkinleştirme sırasında hata alıyorum, yardımcı olur musunuz?',
        'consent' => true,
        'turnstileToken' => 'used-token',
        ...$values,
    ]);

    Carbon::setTestNow(now()->addSeconds($wait));

    return $component->call('submit');
}

/** Başarısız gönderimin ortak izleri: belirteç atıldı, sıfırlama olayı yayınlandı, özet odağı için sayaç arttı. */
function expectRecovery(Testable $component, int $attempt = 1): void
{
    $component->assertDispatched('support-turnstile-reset')->assertSet('turnstileToken', '')->assertSet('errorAttempt', $attempt);
}

it('summarises an empty submission with a link to every field and the same messages', function () {
    $component = Livewire::test(TicketForm::class)->call('submit');

    $html = $component->html();

    foreach (['name' => 'support-name', 'email' => 'support-email', 'subject' => 'support-subject', 'body' => 'support-body', 'consent' => 'support-consent'] as $key => $id) {
        $message = e($component->errors()->first($key));

        expect($html)->toContain('href="#'.$id.'"')
            ->and(substr_count($html, $message))->toBeGreaterThanOrEqual(2)
            ->and($html)->toContain('id="'.$id.'"');
    }

    expect($html)->toContain('data-error-attempt="1"')->toContain('role="group"');
    expectRecovery($component);
});

it('does not move the summary focus counter on live validation or a first render', function () {
    Livewire::test(TicketForm::class)
        ->assertSet('errorAttempt', 0)
        ->assertSee('data-error-attempt="0"', false)
        ->set('subject', 'Lisans')
        ->assertSet('errorAttempt', 0)
        ->assertNotDispatched('support-turnstile-reset');
});

it('resets the single-use token when the submission is too fast', function () {
    expectRecovery(sendTicket(Livewire::test(TicketForm::class), wait: 0)->assertHasErrors('form'));
});

it('resets the token when verification fails and sends the new token on the second try', function () {
    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret-key', 'app.url' => 'https://desk.example.test']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
        ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']])
        ->push(['success' => true, 'hostname' => 'desk.example.test'])]);

    $component = sendTicket(Livewire::test(TicketForm::class), ['turnstileToken' => 'first'])->assertHasErrors('form');
    expectRecovery($component);

    $component->set('turnstileToken', 'second')->call('submit')->assertHasNoErrors();

    expect(Ticket::query()->count())->toBe(1);
    Http::assertSent(fn ($request) => $request['response'] === 'second');
});

it('resets the token when the rate limit rejects the submission', function () {
    foreach (range(1, 3) as $i) {
        sendTicket(Livewire::test(TicketForm::class), ['subject' => "Konu numarası {$i}"])->assertHasNoErrors();
    }

    expectRecovery(sendTicket(Livewire::test(TicketForm::class), ['subject' => 'Dördüncü konu'])->assertHasErrors('form'));
});

it('resets the token when the ticket service rejects the submission', function () {
    SupportQueue::query()->update(['is_active' => false]);

    expectRecovery(sendTicket(Livewire::test(TicketForm::class))->assertHasErrors('form'));
});

it('resets the token of the lookup form on invalid input', function () {
    expectRecovery(Livewire::test(LookupForm::class)->set(['email' => 'not-an-address', 'turnstileToken' => 'used'])->call('submit')->assertHasErrors('email'));
});

it('counts every rejected reply for the summary', function () {
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();

    $component = Livewire::test(PortalReplyForm::class, ['ticket' => $ticket, 'token' => $token])
        ->call('reply')->assertHasErrors('body')->assertSet('errorAttempt', 1)->assertSee('href="#support-reply-body"', false);

    $ticket->forceFill(['status' => TicketStatus::Closed])->save();

    $component->set('body', 'Yine yazıyorum.')->call('reply')->assertHasErrors('body')->assertSet('errorAttempt', 2);
});

it('lists uploaded files with unique removal names, per-file errors and removes them', function () {
    // Livewire geçici yükleme adı zamana bağlıdır; sabitlenmiş saat dosya adını bozar.
    Carbon::setTestNow();

    $component = Livewire::test(TicketForm::class)->set('attachments', [
        UploadedFile::fake()->createWithContent('rapor.txt', 'bir'),
        UploadedFile::fake()->createWithContent('rapor.txt', 'iki'),
        UploadedFile::fake()->create('buyuk.log', (int) ceil((int) config('support.inbound.attachments.max_bytes') / 1024) + 10),
    ]);

    $component->call('submit')->assertHasErrors('attachments.2');

    preg_match_all('/<button[^>]*aria-label="([^"]*rapor\.txt[^"]*)"/', $component->html(), $labels);

    expect($labels[1])->toHaveCount(2)
        ->and(array_unique($labels[1]))->toHaveCount(2)
        ->and($component->html())->toContain('href="#support-attachments"');

    $component->call('removeAttachment', 2)->assertHasNoErrors('attachments.2');

    expect($component->get('attachments'))->toHaveCount(2);
});

it('wires the upload, counter and busy button into the ticket form', function () {
    Livewire::test(TicketForm::class)
        ->assertSee('x-data="uiFileUpload"', false)
        ->assertSee('x-data="uiCharacterCount"', false)
        ->assertSee('wire:target="submit, attachments"', false)
        ->assertSee('wire:loading.class="is-busy"', false);
});

it('renders the shared captcha component with theme and language on every support form', function () {
    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret-key']);
    app()->setLocale('de');

    foreach ([TicketForm::class, LookupForm::class] as $form) {
        Livewire::test($form)
            ->assertSee('data-turnstile', false)
            ->assertSee('data-theme="light"', false)
            ->assertSee('data-language="de"', false)
            ->assertSee('data-captcha-error', false)
            ->assertSee(__('ds_primitives.captcha_load_error'));
    }
});

it('gives every inner support page a breadcrumb that starts at the site home', function () {
    [$ticket, $token] = PortalTestHelpers::ticketWithToken();
    $survey = app(CsatService::class)->issue($ticket);

    $pages = [
        route('support.portal.home'),
        route('support.portal.received'),
        route('support.portal.csat', ['token' => $survey]),
        route('support.portal.csat', ['token' => str_repeat('z', 64)]),
        route('support.portal.ticket', ['ticketRef' => $ticket->public_id, 'token' => 'invalid']),
    ];

    foreach ($pages as $url) {
        expect($this->get($url)->getContent())->toContain('ui-breadcrumb');
    }

    expect(PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token))->getContent())->toContain('ui-breadcrumb');
});

it('shows the support phone in the brand display format with a dialable link', function () {
    $general = app(GeneralSettings::class);
    $general->phone = '+905551234567';
    $general->save();

    $html = $this->get(route('support.portal.home'))->assertOk()->getContent();
    $visible = trim((string) preg_replace('/\s+/', ' ', strip_tags($html)));

    expect($html)->toContain('href="tel:+905551234567"')
        ->and($visible)->toContain('+90 555 123 45 67')
        ->and($visible)->not->toContain('+905551234567');
});

it('submits the satisfaction survey errors into a linked summary', function () {
    $survey = app(CsatService::class)->issue(PortalTestHelpers::ticketWithToken()[0]);

    $this->followingRedirects()->from(route('support.portal.csat', ['token' => $survey]))
        ->post(route('support.portal.csat', ['token' => $survey]), ['rating' => 9])
        ->assertSee('ui-error-summary', false)
        ->assertSee('href="#support-rating"', false)
        ->assertSee('<title>'.__('ds_primitives.error_prefix'), false);
});
