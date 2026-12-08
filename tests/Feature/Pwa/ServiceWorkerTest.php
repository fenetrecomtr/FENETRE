<?php

use App\Settings\PwaSettings;
use App\Support\Pwa\PwaSurface;

/** Yanıt gövdesinden PWA_CONFIG nesnesini çıkarır. */
function swConfig(string $body): array
{
    preg_match('/const PWA_CONFIG = (\{.*?\n\});/s', $body, $matches);

    return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
}

it('serves the admin service worker with scope and cache headers', function () {
    $response = $this->get(route('pwa.admin.sw'))->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('text/javascript')
        ->and($response->headers->get('Service-Worker-Allowed'))->toBe(PwaSurface::panelPath())
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($response->headers->get('ETag'))->not->toBeEmpty();

    expect($response->getContent())->toStartWith("const PWA_BUILD = '");
});

it('embeds a valid config that bypasses livewire, api and other private paths', function () {
    $config = swConfig($this->get(route('pwa.admin.sw'))->getContent());

    expect($config['bypassPrefixes'])->toContain('/livewire', '/api', '/storage')
        ->and($config['cachePublicHtml'])->toBeFalse()
        ->and($config['offlineUrl'])->toBe(route('pwa.offline', [], false))
        ->and($config['offlineUrl'])->toBe(route('pwa.offline', [], false))
        ->and($config['precache'])->not->toContain(route('pwa.offline', [], false))
        ->and($config['staticPrefixes'])->toContain('/build/assets/');

    // Yönetim yüzeyinde panel yolu kapsamın kendisidir, dışlama listesinde olamaz.
    expect($config['bypassPrefixes'])->not->toContain(PwaSurface::panelPath());

    $site = swConfig($this->get(route('pwa.site.sw'))->getContent());
    // Site işçisi izin listesiyle çalışır: yalnız dil önekli sayfalar işlenir, panel yolu eşleşmez.
    expect(preg_match('#'.$site['pagePattern'].'#', PwaSurface::panelPath()))->toBe(0);
});

it('changes the build id when the settings change', function () {
    $first = $this->get(route('pwa.admin.sw'))->getContent();

    app(PwaSettings::class)->fill(['theme_color' => '#abcdef'])->save();

    $second = $this->get(route('pwa.admin.sw'))->getContent();

    preg_match("/PWA_BUILD = '(\w+)'/", $first, $a);
    preg_match("/PWA_BUILD = '(\w+)'/", $second, $b);

    expect($a[1])->not->toBe($b[1]);
});

it('serves a self-removing worker when the surface is disabled', function () {
    app(PwaSettings::class)->fill(['admin_enabled' => false])->save();

    $body = $this->get(route('pwa.admin.sw'))->assertOk()->getContent();

    expect($body)->toContain('unregister()')->toContain('caches.delete')->not->toContain('PWA_CONFIG');
});

it('only calls skipWaiting from the message handler', function () {
    $body = $this->get(route('pwa.admin.sw'))->getContent();

    expect(substr_count($body, 'skipWaiting()'))->toBe(1)
        ->and($body)->toMatch("/addEventListener\('message'.*?skipWaiting\(\)/s");
});
