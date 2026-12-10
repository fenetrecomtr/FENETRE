<?php

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\SubmissionStatus;
use App\Models\Cms\FormSubmission;
use App\Settings\GeneralSettings;
use App\Site\Forms\FormSubmissionNotifier;
use App\Site\Forms\FormToken;
use App\Site\Settings\SiteSettings;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\Forms\Fixtures\SpyFormNotifier;
use Tests\Feature\Site\SiteFixtures;

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    SiteFixtures::everywhere(PageKind::Privacy, 'privacy');

    // Belirteç "çok hızlı" sayılmasın: formun çizildiği an geçmişte.
    $this->token = fn (string $locale = 'tr', FormKey $form = FormKey::Contact): string => (function () use ($locale, $form): string {
        $this->travel(-10)->seconds();
        $token = app(FormToken::class)->issue($form, $locale);
        $this->travel(10)->seconds();

        return $token;
    })->call($this);

    $this->payload = fn (array $override = []): array => [
        'name' => 'Ayşe Yılmaz',
        'email' => 'ayse@example.com',
        'phone' => '+90 532 000 00 00',
        'company' => 'Örnek A.Ş.',
        'subject' => 'Demo talebi',
        'message' => 'ERP çözümünüz hakkında bilgi almak istiyorum.',
        'consent' => '1',
        'consent_version' => 'v1',
        'return_to' => 'contact',
        'form_token' => ($this->token)(),
        ...$override,
    ];
});

it('stores a valid submission encrypted and redirects to the thank-you page', function () {
    $this->post('/forms/contact', ($this->payload)())->assertRedirect('/forms/thanks/contact/')->assertStatus(303);

    $submission = FormSubmission::query()->sole();

    expect($submission->name)->toBe('Ayşe Yılmaz')
        ->and($submission->email)->toBe('ayse@example.com')
        ->and($submission->phone)->toBe('+905320000000')
        ->and($submission->form_key)->toBe(FormKey::Contact)
        ->and($submission->locale)->toBe('tr')
        ->and($submission->status)->toBe(SubmissionStatus::New)
        ->and($submission->consent_version)->toBe('v1')
        ->and($submission->consented_at)->not->toBeNull()
        ->and($submission->ip_hash)->toHaveLength(64)
        ->and($submission->payload)->toBe(['source_path' => 'contact']);

    // Kişisel alanlar veritabanında düz metin tutulmaz; ham IP saklanmaz.
    $raw = DB::table('cms_form_submissions')->first();
    expect($raw->email)->not->toContain('ayse@example.com')->and($raw->message)->not->toContain('ERP');
});

it('serves the thank-you page noindexed and rejects unknown forms', function () {
    $response = $this->get('/forms/thanks/contact/')->assertOk()
        ->assertSee(__('site_forms.forms.contact.thanks_title'))
        ->assertSee('<meta name="robots" content="noindex', false);

    expect((string) $response->headers->get('Cache-Control'))->toContain('public');

    $this->get('/forms/thanks/yok')->assertNotFound();
});

it('notifies the configured recipients but never for spam', function () {
    $spy = new SpyFormNotifier;
    $this->app->instance(FormSubmissionNotifier::class, $spy);

    $settings = app(SiteSettings::class);
    $settings->contact_recipients = ['sales@example.com'];
    $settings->save();

    $this->post('/forms/contact', ($this->payload)())->assertStatus(303);
    $this->post('/forms/contact', ($this->payload)(['message' => 'Bakın https://a.example https://b.example harika fırsat']))->assertStatus(303);

    expect($spy->sent)->toBe([['sales@example.com']])
        ->and(FormSubmission::query()->where('status', SubmissionStatus::Spam->value)->count())->toBe(1);
});

it('falls back to the support address when no recipients are configured', function () {
    $spy = new SpyFormNotifier;
    $this->app->instance(FormSubmissionNotifier::class, $spy);

    $this->post('/forms/contact', ($this->payload)())->assertStatus(303);

    expect($spy->sent)->toBe([[app(GeneralSettings::class)->support_email]]);
});

it('rejects invalid values with 422 and stores nothing', function () {
    $this->post('/forms/contact', ($this->payload)(['email' => 'gecersiz', 'message' => 'kısa', 'name' => 'Ayşe', 'consent' => '']))
        ->assertStatus(422)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect(FormSubmission::query()->count())->toBe(0);
});

it('requires the mandatory fields', function () {
    $this->post('/forms/contact', ['return_to' => 'contact', 'form_token' => ($this->token)()])->assertStatus(422);

    expect(FormSubmission::query()->count())->toBe(0);
});

it('rejects an invalid phone number', function () {
    $this->post('/forms/contact', ($this->payload)(['phone' => 'abc']))->assertStatus(422);

    expect(FormSubmission::query()->count())->toBe(0);
});

it('asks to resubmit (200, values kept) for forged, foreign and too-fast tokens and stores nothing', function () {
    $forged = ($this->payload)(['form_token' => 'sahte.belirtec']);
    $foreignLocale = ($this->payload)(['form_token' => ($this->token)('en')]);
    $foreignForm = ($this->payload)(['form_token' => ($this->token)('tr', FormKey::DemoRequest)]);
    $tooFast = ($this->payload)(['form_token' => app(FormToken::class)->issue(FormKey::Contact, 'tr')]);

    foreach ([$forged, $foreignLocale, $foreignForm, $tooFast] as $body) {
        $this->post('/forms/contact', $body)->assertOk()
            ->assertSee(__('site_forms.notices.resubmit'))
            ->assertSee('value="Ayşe Yılmaz"', false);
    }

    // Süresi dolan belirteç: 30 dakikadan sonra reddedilir.
    $old = ($this->token)();

    $this->travel(31)->minutes();
    $this->post('/forms/contact', ($this->payload)(['form_token' => $old]))->assertOk()->assertSee(__('site_forms.notices.resubmit'));

    expect(FormSubmission::query()->count())->toBe(0);
});

it('pretends success but stores nothing when the honeypot is filled', function () {
    $this->post('/forms/contact', ($this->payload)(['website' => 'https://spam.example']))->assertRedirect('/forms/thanks/contact/');

    expect(FormSubmission::query()->count())->toBe(0);
});

it('limits submissions per client and form, then recovers', function () {
    $settings = app(SiteSettings::class);
    $settings->forms_rate_limit = 2;
    $settings->save();

    foreach (range(1, 2) as $_) {
        $this->post('/forms/contact', ($this->payload)())->assertStatus(303);
    }

    $response = $this->post('/forms/contact', ($this->payload)())->assertStatus(429);

    expect($response->headers->get('Retry-After'))->not->toBeNull()
        ->and(FormSubmission::query()->count())->toBe(2);

    $this->travel(61)->seconds();
    $this->post('/forms/contact', ($this->payload)())->assertStatus(303);
});

it('only accepts the defined form keys', function () {
    $this->post('/forms/unknown', ($this->payload)())->assertStatus(405);
});

it('does not require a session or CSRF token and sets no cookie', function () {
    $response = $this->post('/forms/contact', ($this->payload)())->assertStatus(303);

    expect($response->headers->getCookies())->toBe([]);
});
