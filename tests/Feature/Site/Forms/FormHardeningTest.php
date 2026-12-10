<?php

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\FormSubmission;
use App\Models\Cms\NotFoundHit;
use App\Models\User;
use App\Site\Forms\FormSubmittedMail;
use App\Site\Forms\FormToken;
use App\Site\Routing\RouteResolver;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Site\SiteFixtures;

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    SiteFixtures::everywhere(PageKind::Privacy, 'privacy');

    $this->aged = function (callable $issue): string {
        $this->travel(-10)->seconds();
        $token = $issue();
        $this->travelBack();

        return $token;
    };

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

it('never lets a failed form response (which echoes personal data) into shared caches', function () {
    $response = $this->post('/forms/contact', ['name' => 'Ayşe', 'email' => 'bozuk', 'form_token' => 'x', 'return_to' => 'contact']);

    $response->assertStatus(422);

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')->not->toContain('public');
});

it('issues a fresh single-use token that cannot be replayed', function () {
    $token = ($this->aged)(fn (): string => app(FormToken::class)->issue(FormKey::Contact, 'tr'));

    $this->post('/forms/contact', ($this->payload)($token))->assertRedirect('/forms/thanks/contact/');
    $this->post('/forms/contact', ($this->payload)($token))->assertOk()->assertSee(__('site_forms.notices.resubmit'));

    expect(FormSubmission::query()->count())->toBe(1);
});

it('serves a fresh token from an uncacheable endpoint', function () {
    $response = $this->getJson('/forms/token/contact')->assertOk();

    expect($response->json('token'))->toBeString()->not->toBeEmpty()
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $this->getJson('/forms/token/unknown')->assertNotFound();
});

it('requires a passing challenge on top of the single-use token once captcha is on', function () {
    $settings = app(SiteSettings::class);
    $settings->forms_captcha_enabled = true;
    $settings->save();

    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret']);

    // Eşleşen ilk sahte yanıt kazandığından iki sonuç tek sırada verilir: önce ret, sonra kabul.
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
        ->push(['success' => false, 'error-codes' => ['invalid-input-response']])
        ->push(['success' => true, 'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST)])]);

    $fresh = ($this->aged)(fn (): string => app(FormToken::class)->issue(FormKey::Contact, 'tr'));
    $this->post('/forms/contact', ($this->payload)($fresh, ['cf-turnstile-response' => 'bad']))
        ->assertStatus(422)->assertSee(__('site_ui.forms.errors.captcha'));

    $fresh = ($this->aged)(fn (): string => app(FormToken::class)->issue(FormKey::Contact, 'tr'));
    $this->post('/forms/contact', ($this->payload)($fresh, ['cf-turnstile-response' => 'good']))->assertRedirect('/forms/thanks/contact/');

    expect(FormSubmission::query()->count())->toBe(1);
});

it('emails the configured recipients and notifies panel users who can read forms', function () {
    Mail::fake();

    $settings = app(SiteSettings::class);
    $settings->contact_recipients = ['sales@example.test'];
    $settings->save();

    $viewer = User::factory()->support()->create(['is_active' => true]);
    $other = User::factory()->create(['is_active' => true]);

    $token = ($this->aged)(fn (): string => app(FormToken::class)->issue(FormKey::Contact, 'tr'));
    $this->post('/forms/contact', ($this->payload)($token))->assertRedirect('/forms/thanks/contact/');

    Mail::assertQueued(FormSubmittedMail::class, fn (FormSubmittedMail $mail): bool => $mail->hasTo('sales@example.test') && $mail->hasReplyTo('ayse@example.com'));

    expect($viewer->notifications()->count())->toBe(1)->and($other->notifications()->count())->toBe(0);
});

it('does not notify for spam submissions', function () {
    Mail::fake();

    $settings = app(SiteSettings::class);
    $settings->contact_recipients = ['sales@example.test'];
    $settings->save();

    $token = ($this->aged)(fn (): string => app(FormToken::class)->issue(FormKey::Contact, 'tr'));
    $this->post('/forms/contact', ($this->payload)($token, ['message' => 'Bak http://a.test ve http://b.test hemen']))->assertRedirect();

    Mail::assertNothingQueued();
});

it('prunes form submissions past retention and old 404 counters', function () {
    $settings = app(SiteSettings::class);
    $settings->forms_retention_days = 30;
    $settings->save();

    $old = FormSubmission::factory()->create();
    $old->forceFill(['created_at' => now()->subDays(31)])->saveQuietly();
    $fresh = FormSubmission::factory()->create();

    NotFoundHit::record('tr', '/eski');
    NotFoundHit::query()->update(['last_seen_at' => now()->subDays(91)]);
    NotFoundHit::record('tr', '/yeni');

    $this->artisan('site:prune')->assertSuccessful();

    expect(FormSubmission::withTrashed()->pluck('id')->all())->toBe([$fresh->getKey()])
        ->and(NotFoundHit::query()->pluck('path')->all())->toBe(['/yeni']);
});

it('prunes expired page cache files and keeps live ones', function () {
    $directory = sys_get_temp_dir().'/page-cache-'.uniqid();
    config(['cache.stores.page.path' => $directory, 'cache.stores.page.lock_path' => $directory.'/locks']);
    mkdir($directory.'/ab', 0777, true);
    file_put_contents($directory.'/ab/expired', (now()->getTimestamp() - 60).'x');
    file_put_contents($directory.'/ab/live', (now()->getTimestamp() + 3600).'x');

    $this->artisan('site:prune')->assertSuccessful();

    expect(file_exists($directory.'/ab/expired'))->toBeFalse()
        ->and(file_exists($directory.'/ab/live'))->toBeTrue();

    File::deleteDirectory($directory);
});

it('stops recording new 404 paths once the counter table reaches its cap', function () {
    config(['site.not_found.max_rows' => 2]);
    NotFoundHit::record('tr', '/bir');
    NotFoundHit::record('tr', '/iki');
    cache()->forget('site:404-rows');

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (X11) Gecko'])->get('/uc/')->assertNotFound();

    expect(NotFoundHit::query()->count())->toBe(2);
});

it('does not cache 404 resolutions so random paths cannot grow the cache table', function () {
    SiteFixtures::everywhere(PageKind::Standard, 'var');
    $key = fn (string $path): string => 'site:route:'.SeoEpoch::current().':tr:'.sha1($path);
    $resolver = app(RouteResolver::class);

    $resolver->resolve('tr', 'rastgele-yol');
    $resolver->resolve('tr', 'var');

    expect(Cache::has($key('rastgele-yol')))->toBeFalse()->and(Cache::has($key('var')))->toBeTrue();
});
