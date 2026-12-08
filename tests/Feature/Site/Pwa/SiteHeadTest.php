<?php

use App\Enums\Cms\PageKind;
use App\Settings\PwaSettings;
use Tests\Feature\Site\SiteFixtures;

/*
| Site sayfasının PWA <head> verisi: manifest, ikonlar, tek tema rengi (koyu varyant yok), kayıt betiği ve küçük istemci yapılandırması.
| Panel sayfasının <head> verisi ayrıdır ve değişmez (bkz. tests/Feature/Pwa/PanelHeadTest.php).
*/

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Home, '');
});

/** @return array<string, mixed> */
function pwaClientConfig(string $html): array
{
    preg_match('/<script type="application\/json" id="pwa-config">(.*?)<\/script>/s', $html, $match);

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

it('adds the manifest, a single theme color and the platform metas to the site head', function () {
    $settings = app(PwaSettings::class);
    $settings->theme_color = '#123456';
    $settings->save();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<link rel="manifest" href="/manifest.webmanifest">')
        ->toContain('<meta name="theme-color" content="#123456">')
        ->toContain('rel="apple-touch-icon"')->toContain('apple-mobile-web-app-capable')
        ->not->toContain('prefers-color-scheme: dark')->not->toContain('color-scheme" content="light dark"')
        ->and(substr_count($html, 'name="theme-color"'))->toBe(1)
        ->and(substr_count($html, 'name="color-scheme"'))->toBe(1);
});

it('embeds only the registration config and loads the site worker script as an asset', function () {
    $html = $this->get('/en/')->assertOk()->getContent();
    $config = pwaClientConfig($html);

    expect(array_keys($config))->toEqualCanonicalizing(['enabled', 'surface', 'swUrl', 'scope', 'buildId'])
        ->and($config)->toMatchArray(['enabled' => true, 'surface' => 'site', 'swUrl' => '/sw.js', 'scope' => '/'])
        ->and($html)->toContain('site-pwa')->not->toContain('<script>')
        ->and(preg_match('#<script(?![^>]*\bsrc=)(?![^>]*type="application/(?:ld\+)?json")#', $html))->toBe(0);
});

it('drops manifest, config and script but keeps icons when the site app is disabled', function () {
    app(PwaSettings::class)->fill(['site_enabled' => false])->save();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('rel="manifest"')->not->toContain('id="pwa-config"')->not->toContain('site-pwa')
        ->toContain('rel="apple-touch-icon"')->toContain('favicon-32.png');
});

it('registers the worker only from the client entry and never from inline code', function () {
    $entry = (string) file_get_contents(resource_path('js/entries/site-pwa.js'));

    expect($entry)->toContain('serviceWorker.register')->toContain("updateViaCache: 'none'")->toContain('pwa:clear')->toContain('CLEAR_CACHES')
        ->not->toContain('skipWaiting()')->not->toContain("type: 'SKIP_WAITING'");
});

it('keeps the new-version prompt on the design system status banner', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('x-data="statusBanner"')->toContain('data-status-refresh');
});
