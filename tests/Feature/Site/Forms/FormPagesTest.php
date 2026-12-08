<?php

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\FormSubmission;
use App\Settings\GeneralSettings;
use App\Site\Forms\FormToken;
use App\Site\Settings\SiteSettings;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Site\SiteFixtures;

/*
| İletişim sayfası, `contact_form` bloğu, JS'siz gönderim akışı, hata yeniden çizimi ve teşekkür sayfası.
| Ana dil (tr) öneksiz, diğer diller önekli adreslerdedir; adresler sonu `/` olan biçimdedir.
*/

/** Sayfa HTML'inden formun gizli `form_token` alanının değerini okur. */
function formPageToken(string $html): string
{
    preg_match('/name="form_token" value="([^"]*)"/', $html, $match);

    return $match[1] ?? '';
}

/** Ayarlardaki iletişim bilgilerini doldurur. */
function formPageBrandContact(): void
{
    $general = app(GeneralSettings::class);
    $general->phone = '+90 555 000 00 00';
    $general->support_email = 'destek@example.org';
    $general->address = "Örnek Mah. 1. Sok.\nİstanbul";
    $general->save();
}

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Privacy, 'privacy');

    $this->payload = fn (string $token, array $override = []): array => [
        'name' => 'Ayşe Yılmaz',
        'email' => 'ayse@example.com',
        'message' => 'ERP çözümünüz hakkında bilgi almak istiyorum.',
        'consent' => '1',
        'return_to' => 'contact',
        'form_token' => $token,
        ...$override,
    ];
});

it('renders the contact page with a default form when no form block exists', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain('data-site-form')
        ->toContain('action="/forms/contact/#site-form-contact"')
        ->toContain('data-token-url="/forms/token/contact/"')
        ->toContain('name="return_to" value="contact"')
        ->toContain('name="consent_version" value="v1"')
        ->toContain('name="website"')
        ->toContain('href="/privacy/"')
        // Sayfa önbelleğe girdiği için belirteç HTML'e basılmaz.
        ->and(formPageToken($html))->toBe('')
        // CSP: satır içi stil ve betik yok.
        ->and($html)->not->toContain(' style="')->not->toContain('<script>');
});

it('renders the form block with panel text and honours the phone and company toggles', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'contact_form', 'data' => [
            'title' => 'Bize Yazın',
            'intro' => 'Size dönelim.',
            'form_key' => 'contact',
            'show_phone' => false,
            'show_company' => true,
            'consent_version' => 'v7',
        ]],
    ]);

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect($html)->toContain('Bize Yazın')->toContain('Size dönelim.')
        ->toContain('name="consent_version" value="v7"')
        ->toContain('name="company"')->toContain('name="subject"')
        ->not->toContain('name="phone"')
        ->and(substr_count($html, 'data-site-form'))->toBe(1);
});

it('renders the demo request form without the subject field and with its own submit label', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'contact_form', 'data' => ['form_key' => 'demo_request', 'show_phone' => true, 'show_company' => true, 'consent_version' => 'v1']],
    ]);

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect($html)->toContain('action="/forms/demo_request/#site-form-demo-request"')
        ->toContain(__('site_forms.forms.demo_request.submit'))
        ->not->toContain('name="subject"');
});

it('skips a form block with an unknown form key', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'contact_form', 'data' => ['form_key' => 'yok', 'consent_version' => 'v1']],
    ]);

    $html = $this->get('/contact/')->assertOk()->getContent();

    // Geçersiz blok basılmaz; sayfada form bloğu sayılmadığı için varsayılan form devreye girer.
    expect(substr_count($html, 'data-site-form'))->toBe(1)->and($html)->toContain('action="/forms/contact/#site-form-contact"');
});

it('shows the contact details card from settings and omits it when settings are empty', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    formPageBrandContact();

    $html = $this->get('/contact/')->assertOk()->getContent();
    $card = substr($html, (int) strpos($html, 'site-contact-details'));

    expect($card)->toContain('href="tel:+905550000000"')->toContain('+90 555 000 00 00')
        ->toContain('href="mailto:destek@example.org"')
        ->toContain('Örnek Mah. 1. Sok.')->toContain('google.com/maps')
        ->toContain(__('site_forms.contact.directions'));

    $general = app(GeneralSettings::class);
    $general->phone = null;
    $general->whatsapp = null;
    $general->support_email = null;
    $general->address = null;
    $general->working_hours = [];
    $general->save();

    $this->get('/contact/')->assertOk()->assertDontSee('site-contact-details');
});

it('renders the form in every language with translated labels and a localized action', function (string $locale, string $prefix) {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $html = $this->get($prefix.'/contact/')->assertOk()->getContent();

    expect($html)->toContain('action="'.$prefix.'/forms/contact/#site-form-contact"')
        ->toContain('data-token-url="'.$prefix.'/forms/token/contact/"')
        ->toContain(__('site_ui.forms.fields.message', [], $locale))
        ->toContain(__('site_forms.forms.contact.submit', [], $locale))
        ->toContain('<html lang="'.$locale.'"');
})->with([['tr', ''], ['en', '/en'], ['de', '/de'], ['fr', '/fr'], ['nl', '/nl']]);

it('serves the whole no-JS flow: first submit is bounced with a fresh token, the second one is accepted', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    // JS yok: belirteç alanı boş gider.
    $bounced = $this->post('/forms/contact/', ($this->payload)(''));
    $bounced->assertOk()->assertSee(__('site_forms.notices.resubmit'));

    $html = $bounced->getContent();
    $token = formPageToken($html);

    expect($token)->not->toBe('')
        ->and($html)->toContain('value="Ayşe Yılmaz"')->toContain('value="ayse@example.com"')
        ->and((string) $bounced->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $bounced->headers->get('X-Robots-Tag'))->toContain('noindex');

    // İkinci gönderim: kullanıcı en az birkaç saniye sonra tekrar gönderir.
    $this->travel(3)->seconds();
    $this->post('/forms/contact/', ($this->payload)($token))->assertRedirect('/forms/thanks/contact/')->assertStatus(303);

    expect(FormSubmission::query()->count())->toBe(1);
});

it('re-renders the page with field errors, 422, preserved input and accessible error wiring', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $token = app(FormToken::class)->issueFresh(FormKey::Contact, 'tr');
    $this->travel(3)->seconds();

    $response = $this->post('/forms/contact/', ($this->payload)($token, ['email' => 'gecersiz', 'message' => 'kısa', 'phone' => '', 'cf-turnstile-response' => 'gizli-yanit']))
        ->assertStatus(422);
    $html = $response->getContent();

    expect($html)->toContain('value="gecersiz"')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="site-form-contact-email-error"')
        ->toContain('id="site-form-contact-email-error"')
        ->toContain(__('site_ui.forms.validation.email'))
        ->toContain(__('site_forms.notices.invalid'))
        // Hata sayfası kişisel veri yansıtır: önbelleğe girmez, dizinlenmez; bot yanıtı ve eski belirteç geri yazılmaz.
        ->not->toContain('gizli-yanit')
        ->and(formPageToken($html))->not->toBe('')->not->toBe($token)
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and(SiteFixtures::h1Count($html))->toBe(1);

    expect(FormSubmission::query()->count())->toBe(0);
});

it('keeps the consent checkbox state and shows its error when consent is missing', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $token = app(FormToken::class)->issueFresh(FormKey::Contact, 'tr');
    $this->travel(3)->seconds();

    $html = $this->post('/forms/contact/', ($this->payload)($token, ['consent' => '']))->assertStatus(422)->getContent();

    expect($html)->toContain('id="site-form-contact-consent-error"')->toContain(__('site_ui.forms.validation.accepted'));
});

it('renders the rate-limit answer inside the form with 429 and Retry-After', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $settings = app(SiteSettings::class);
    $settings->forms_rate_limit = 1;
    $settings->save();
    RateLimiter::clear('site-form:'.sha1('127.0.0.1|contact'));

    $this->post('/forms/contact/', ($this->payload)(''))->assertOk();

    $response = $this->post('/forms/contact/', ($this->payload)(''))->assertStatus(429)->assertSee(__('site_ui.forms.errors.rate_limited'));

    expect($response->headers->get('Retry-After'))->not->toBeNull()
        ->and($response->getContent())->toContain('data-site-form')->toContain('value="Ayşe Yılmaz"');
});

it('falls back to a standalone form page when the origin page cannot be resolved', function () {
    $response = $this->post('/forms/contact/', ($this->payload)('', ['return_to' => 'yok-boyle-sayfa']))->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('data-site-form')->toContain(__('site_forms.notices.resubmit'))
        ->and(SiteFixtures::h1Count($html))->toBe(1)
        ->and((string) $response->headers->get('X-Robots-Tag'))->toContain('noindex');
});

it('re-renders a failed demo request form on the page that carries it', function () {
    SiteFixtures::everywhere(PageKind::Standard, 'demo', [
        ['type' => 'contact_form', 'data' => ['title' => 'Demo İste', 'form_key' => 'demo_request', 'consent_version' => 'v1']],
    ]);

    $html = $this->post('/forms/demo_request/', ($this->payload)('', ['return_to' => 'demo', 'name' => 'Demo Kişi']))->assertOk()->getContent();

    expect($html)->toContain('Demo İste')->toContain('value="Demo Kişi"')->toContain('site-form-demo-request');
});

it('draws the captcha widget only when it is enabled and configured', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $this->get('/contact/')->assertOk()->assertDontSee('cf-turnstile', false)->assertDontSee('challenges.cloudflare.com', false);

    $settings = app(SiteSettings::class);
    $settings->forms_captcha_enabled = true;
    $settings->save();
    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret']);

    $this->get('/contact/')->assertOk()
        ->assertSee('data-sitekey="site-key"', false)
        ->assertSee('src="https://challenges.cloudflare.com/turnstile/v0/api.js"', false)
        ->assertSee(__('site_forms.captcha.noscript'));

    config(['site.forms.turnstile_script_url' => 'https://captcha.example.test/api.js']);

    $this->get('/contact/')->assertOk()->assertSee('src="https://captcha.example.test/api.js"', false);

    // Güvensiz (https olmayan) adres yok sayılır.
    config(['site.forms.turnstile_script_url' => 'http://evil.example.test/api.js']);

    $this->get('/contact/')->assertOk()->assertDontSee('evil.example.test', false);
});

it('serves the thank-you page in every language, noindexed, with a home call to action', function (string $locale, string $prefix) {
    $response = $this->get($prefix.'/forms/thanks/contact/')->assertOk();
    $html = $response->getContent();

    expect($html)->toContain(__('site_forms.forms.contact.thanks_title', [], $locale))
        ->toContain(__('site_forms.thanks.home', [], $locale))
        ->toContain('<meta name="robots" content="noindex,nofollow">')
        ->and(SiteFixtures::h1Count($html))->toBe(1);

    $this->get($prefix.'/forms/thanks/demo_request/')->assertOk()->assertSee(__('site_forms.forms.demo_request.thanks_title', [], $locale));
})->with([['tr', ''], ['en', '/en'], ['de', '/de'], ['fr', '/fr'], ['nl', '/nl']]);

it('prefers thank-you text and call to action written in the panel form block', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'contact_form', 'data' => [
            'form_key' => 'contact',
            'consent_version' => 'v1',
            'thanks_title' => 'Harika, aldık',
            'thanks_text' => 'Yarın döneceğiz.',
            'thanks_cta_label' => 'Fiyatlara Bak',
            'thanks_cta_url' => '/pricing',
        ]],
    ]);

    $this->get('/forms/thanks/contact/')->assertOk()
        ->assertSee('Harika, aldık')->assertSee('Yarın döneceğiz.')->assertSee('Fiyatlara Bak')
        ->assertSee('href="/pricing/"', false)
        ->assertDontSee(__('site_forms.forms.contact.thanks_title'));

    // Başka formun teşekkür sayfası bu bloktan etkilenmez.
    $this->get('/forms/thanks/demo_request/')->assertOk()->assertSee(__('site_forms.forms.demo_request.thanks_title'));
});

it('ignores the thank-you text of a form block outside its visibility window', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'contact_form', 'data' => [
            'form_key' => 'contact',
            'consent_version' => 'v1',
            'thanks_title' => 'Süresi Dolan Başlık',
            'visible_until' => '2020-01-01 00:00:00',
        ]],
    ]);

    $this->get('/forms/thanks/contact/')->assertOk()
        ->assertDontSee('Süresi Dolan Başlık')
        ->assertSee(__('site_forms.forms.contact.thanks_title'));
});

it('prints opening hours as an en dash range', function () {
    $general = app(GeneralSettings::class);
    $general->working_hours = [['day' => 'monday', 'is_open' => true, 'opens_at' => '09:00', 'closes_at' => '18:00']];
    $general->save();
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $this->get('/contact/')->assertOk()->assertSee('09:00–18:00')->assertDontSee('09:00 - 18:00');
});

it('does not set cookies on the form page, the failure page or the thank-you page', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    foreach ([$this->get('/contact/'), $this->post('/forms/contact/', ($this->payload)('')), $this->get('/forms/thanks/contact/')] as $response) {
        expect($response->headers->getCookies())->toBe([]);
    }
});

it('lays the contact form beside the contact card and prints the page content once', function () {
    formPageBrandContact();
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect($html)->toContain('ui-contact-layout ui-container ui-split')
        ->toContain('ui-split-main')
        ->toContain('ui-split-aside')
        ->and(substr_count($html, 'name="form_token"'))->toBe(1)
        ->and(substr_count($html, 'id="site-contact-details-title"'))->toBe(1);
});

it('answers an invalid submission with a linked error summary and a prefixed title', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    $token = formPageToken($this->get('/contact/')->getContent());
    $this->travel(10)->seconds();

    $response = $this->post('/forms/contact/', ($this->payload)($token, ['name' => '', 'consent' => '']));
    $html = $response->getContent();

    preg_match_all('/href="#([^"]+-(?:name|consent))"/', $html, $links);

    expect($html)->toContain('ui-error-summary')->toContain('<title>'.__('ds_primitives.error_prefix'))
        ->and($links[1])->toHaveCount(2);

    foreach ($links[1] as $id) {
        expect($html)->toContain('id="'.$id.'"');
    }
});
