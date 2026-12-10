<?php

use App\Site\Pwa\SiteServiceWorker;
use App\Support\Panel\PanelPath;
use Tests\Support\Accounts;

$locales = ['tr', 'en', 'de', 'fr', 'nl'];

it('uses localized slugs with a trailing slash and no prefix for the primary language', function (): void {
    expect(Accounts::path('login'))->toBe('/giris/')
        ->and(Accounts::path('register'))->toBe('/kayit-ol/')
        ->and(Accounts::path('forgot'))->toBe('/sifremi-unuttum/')
        ->and(Accounts::path('login', 'en'))->toBe('/en/login/')
        ->and(Accounts::path('register', 'en'))->toBe('/en/register/')
        ->and(Accounts::path('login', 'de'))->toBe('/de/anmelden/')
        ->and(Accounts::path('login', 'fr'))->toBe('/fr/connexion/')
        ->and(Accounts::path('login', 'nl'))->toBe('/nl/inloggen/')
        ->and(Accounts::url('login', 'tr'))->toEndWith('/giris/');
});

it('serves every screen in every language, private and out of the index', function (string $locale): void {
    foreach (['login', 'register', 'forgot', 'verify'] as $page) {
        $response = $this->get(Accounts::path($page, $locale))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<html lang="'.$locale.'"', false)
            ->assertSee('noindex', false);

        expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
            ->and((string) $response->getContent())->not->toContain('?lang=')->toContain('name="_token"');
    }
})->with($locales);

it('has no default-language prefix', function (): void {
    $this->get('/tr/giris/')->assertNotFound();
});

it('reserves every account slug so content pages cannot take it', function (): void {
    foreach (config('accounts.slugs') as $slugs) {
        foreach ($slugs as $slug) {
            expect(PanelPath::reservedSegments())->toContain($slug);
        }
    }
});

it('keeps the account screens and the customer area out of the service worker', function (): void {
    $script = app(SiteServiceWorker::class)->script();
    preg_match('/const PWA_CONFIG = (\{.*?\n\});/s', $script, $match);
    $config = json_decode($match[1], true);
    $cacheable = fn (string $path): bool => preg_match('~'.$config['pagePattern'].'~', $path) === 1
        && preg_match('~'.$config['dynamicPattern'].'~', $path) !== 1;

    foreach (config('accounts.slugs') as $page => $slugs) {
        foreach (array_keys($slugs) as $locale) {
            expect($cacheable(Accounts::path($page, $locale)))->toBeFalse("{$page} {$locale}");
        }
    }

    expect($cacheable('/hesabim/'))->toBeFalse()
        ->and($cacheable('/hesabim/faturalar/'))->toBeFalse()
        ->and($cacheable('/en/account/invoices/'))->toBeFalse()
        ->and($cacheable('/billing'))->toBeFalse()
        ->and($cacheable('/iletisim/'))->toBeTrue()
        ->and($cacheable('/en/contact/'))->toBeTrue();
});

it('offers password managers and works without JavaScript', function (): void {
    $this->get(Accounts::path('login'))
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('action="'.url('/').'/giris/"', false)
        ->assertSee(Accounts::path('forgot'), false)
        ->assertSee(Accounts::path('register'), false);

    $this->get(Accounts::path('register'))
        ->assertSee('autocomplete="name"', false)
        ->assertSee('autocomplete="new-password"', false);
});

it('removed the e-mail link access flow', function (): void {
    $this->get('/billing/access')->assertNotFound();
    expect($this->post('/billing/access', ['email' => 'a@example.com'])->getStatusCode())->toBeIn([404, 405]);
    expect(app('router')->getRoutes()->getByName('billing.access'))->toBeNull();
});

it('masks every token path of the account screens in the web server log template', function (string $page) {
    $template = (string) file_get_contents(base_path('deploy/nginx/site.conf.example'));

    foreach ((array) config('accounts.slugs.'.$page) as $slug) {
        expect(substr_count($template, '|'.$slug.'|') + substr_count($template, '|'.$slug.')'))->toBe(2, $slug);
    }
})->with(['reset', 'verify']);
