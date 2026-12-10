<?php

use App\Settings\PwaSettings;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/*
| Genel site hizmet işçisi: yapılandırma (URL şemasına uygun sayfa/dinamik desenleri), başlıklar, panel işçisinden ayrılığı ve
| betiğin güvenlik kuralları (kullanıcıya özel yanıt saklanmaz, otomatik devralma yok).
*/

/**
 * Üretilen betikteki `PWA_CONFIG` nesnesini çözer.
 *
 * @return array<string, mixed>
 */
function siteWorkerConfig(string $script): array
{
    preg_match('/const PWA_CONFIG = (\{.*?\n\});/s', $script, $match);

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

/** JS düzenli ifadesini (kaçışlar PCRE ile uyumludur) PHP'de sınar. */
function matchesWorkerPattern(string $pattern, string $path): bool
{
    return preg_match('#'.str_replace('#', '\\#', $pattern).'#', strtolower($path)) === 1;
}

it('serves the site worker with the site configuration and a root scope', function () {
    $response = $this->get('/sw.js')->assertOk();
    $script = $response->getContent();
    $config = siteWorkerConfig($script);

    expect($response->headers->get('Content-Type'))->toStartWith('text/javascript')
        ->and($response->headers->get('Service-Worker-Allowed'))->toBe('/')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache')
        ->and($script)->toMatch("/const PWA_BUILD = '[a-f0-9]{16}';/")
        ->and($config['surface'])->toBe('site')
        ->and($config['scope'])->toBe('/')
        ->and($config['offlineUrl'])->toBe('/pwa/site/offline')
        ->and($config['assetPrefixes'])->toContain('/build/')->toContain('/fonts/')
        ->and($config['networkTimeoutMs'])->toBeGreaterThan(0);
});

it('precaches only files that exist and answer', function () {
    $config = siteWorkerConfig($this->get('/sw.js')->getContent());

    expect($config['precache'])->toContain('/errors/errors.css')->toContain('/errors/errors.js');

    foreach ($config['precache'] as $path) {
        // Sabit dosyalar web sunucusunca sunulur (testte çekirdek yoktur): diskte olmaları yeter; ikonlar uygulamadan gelir.
        str_starts_with($path, '/pwa/icons/')
            ? $this->get($path)->assertOk()
            : expect(file_exists(public_path($path)))->toBeTrue($path);
    }

    $this->get($config['offlineUrl'])->assertOk();
});

it('treats every unprefixed path of the main language as a page candidate and prefixed languages too', function (string $path) {
    $config = siteWorkerConfig($this->get('/sw.js')->getContent());

    expect(matchesWorkerPattern($config['pagePattern'], $path))->toBeTrue();
})->with(['/', '/iletisim/', '/iletisim', '/hizmetlerimiz/web-tasarim/', '/en/', '/en/contact/', '/de/blog/post/', '/fr/', '/nl/over-ons/']);

it('leaves panel, API, payments, support, status, files and technical endpoints to the network', function (string $path) {
    $config = siteWorkerConfig($this->get('/sw.js')->getContent());

    expect(matchesWorkerPattern($config['pagePattern'], $path))->toBeFalse();
})->with([
    '/admin', '/admin/login', '/api/v1/customers', '/livewire/update', '/support', '/support/tickets/abc', '/billing/portal', '/hesabim/', '/hesabim/faturalar/', '/checkout',
    '/pay/abc', '/status', '/status/incidents/1', '/account', '/build/assets/app.js', '/storage/x.png', '/pwa/offline', '/up', '/_preview/page/abc/tr',
    '/sw.js', '/manifest.webmanifest', '/robots.txt', '/sitemap.xml', '/llms.txt', '/iletisim.md', '/index.md', '/.well-known/assetlinks.json', '/favicon.ico',
]);

it('keeps search and form endpoints on the network in every language', function (string $path, bool $dynamic) {
    $config = siteWorkerConfig($this->get('/sw.js')->getContent());

    expect(matchesWorkerPattern($config['dynamicPattern'], $path))->toBe($dynamic);
})->with([
    ['/search/', true], ['/search', true], ['/forms/contact', true], ['/forms/token/contact', true],
    ['/en/search/', true], ['/de/forms/contact', true], ['/fr/search', true],
    ['/blog/', false], ['/en/blog/', false], ['/searching/', false], ['/en/', false], ['/iletisim/', false],
]);

it('answers a conditional worker request with 304', function () {
    $etag = $this->get('/sw.js')->headers->get('ETag');

    $this->get('/sw.js', ['If-None-Match' => $etag])->assertStatus(304);
});

it('keeps the admin worker untouched and separate from the site worker', function () {
    $script = $this->get('/pwa/admin/sw.js')->assertOk()->getContent();

    expect($script)->toContain('"surface": "admin"')->toContain('"offlineUrl": "/pwa/offline"')
        ->not->toContain('x-sw-stored-at')->not->toContain('pagePattern');
});

it('serves the cleanup script instead when the site app is turned off', function () {
    $settings = app(PwaSettings::class);
    $settings->site_enabled = false;
    $settings->save();

    $script = $this->get('/sw.js')->assertOk()->getContent();

    expect($script)->not->toContain('PWA_CONFIG')->not->toContain('x-sw-stored-at')->toContain('caches.delete');
});

it('never stores private, cookie-varying or non-page responses and ignores non-GET requests', function () {
    $script = (string) file_get_contents(resource_path('pwa/site-sw.js'));

    expect($script)->toContain("request.method !== 'GET'")
        ->toContain("includes('public')")->toContain('no-store|private')->toContain('cookie|accept-language')
        ->toContain("includes('text/html')")->toContain('response.redirected')
        ->toContain("request.headers.has('range')")->toContain('url.origin !== self.location.origin');
});

it('does not take over automatically: skipWaiting only on the explicit message', function () {
    $script = (string) file_get_contents(resource_path('pwa/site-sw.js'));

    expect(substr_count($script, 'skipWaiting()'))->toBe(1)
        ->and($script)->toContain("type === 'SKIP_WAITING'")
        ->and($script)->toContain('navigationPreload.enable()')->toContain('event.preloadResponse')
        ->and($script)->toContain("type === 'CLEAR_CACHES'");
});

it('keeps one previous build of the page caches and drops older ones', function () {
    $script = (string) file_get_contents(resource_path('pwa/site-sw.js'));

    expect($script)->toContain('.slice(0, 2)')->toContain('caches.delete(name)');
});

it('generates a script that parses', function () {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('Node bulunamadı.');
    }

    $file = sys_get_temp_dir().'/'.uniqid('site-sw-', true).'.js';
    file_put_contents($file, $this->get('/sw.js')->getContent());

    try {
        $process = new Process([$node, '--check', $file]);
        $process->run();
    } finally {
        @unlink($file);
    }

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());
});

it('answers every same-origin GET navigation so the preload response is never wasted', function () {
    $script = (string) file_get_contents(resource_path('pwa/site-sw.js'));

    // Dışlanan gezinme de yanıtlanır (aksi halde tarayıcı isteği ikinci kez gönderir ve flash iletisi kaybolur).
    expect($script)->toContain('event.respondWith(isPage(url) ? navigate(event, url) : passThrough(event))');
});

it('passes excluded navigations through without ever storing them and falls back to the offline page', function () {
    $script = (string) file_get_contents(resource_path('pwa/site-sw.js'));
    preg_match('/async function passThrough\(event\) \{.*?\n\}/s', $script, $function);

    expect($function[0] ?? '')->toContain('await fetchPage(event)')->toContain('offlinePage()')
        ->not->toContain('storePage')->not->toContain('caches.open')->not->toContain('findPage');
});

it('consumes the preload response exactly once per navigation', function () {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('Node bulunamadı.');
    }

    $probe = sys_get_temp_dir().'/'.uniqid('site-sw-probe-', true).'.js';
    file_put_contents($probe, "const listeners = {};\n"
        ."const writes = [];\n"
        ."global.self = { location: { origin: 'http://site.test' }, addEventListener: (type, fn) => { listeners[type] = fn; } };\n"
        ."global.Response = class { static error() { return 'error'; } };\n"
        ."global.caches = { match: async () => 'offline-page', open: async () => { writes.push('open'); return {}; }, keys: async () => [] };\n"
        ."let fetches = 0; global.fetch = async () => { fetches++; return 'network'; };\n"
        .$this->get('/sw.js')->getContent()."\n"
        ."const run = async (path, preload) => { let answer = null; listeners.fetch({ request: { method: 'GET', mode: 'navigate', url: 'http://site.test' + path, headers: new Map() }, preloadResponse: preload, respondWith: (value) => { answer = value; }, waitUntil: () => {} }); return answer === null ? 'untouched' : await answer; };\n"
        ."(async () => { const out = {};\n"
        ."for (const path of ['/checkout', '/hesabim/lisanslar/', '/support', '/search/', '/admin/login']) { out[path] = await run(path, Promise.resolve('preloaded')); }\n"
        ."const offline = Promise.reject(new TypeError('offline')); offline.catch(() => {});\n"
        ."out.offline = await run('/support', offline); out.fetches = fetches; out.writes = writes.length; console.log(JSON.stringify(out)); })();\n");

    try {
        $process = new Process([$node, $probe]);
        $process->run();
    } finally {
        @unlink($probe);
    }

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and(json_decode(trim($process->getOutput()), true))->toBe([
            '/checkout' => 'preloaded', '/hesabim/lisanslar/' => 'preloaded', '/support' => 'preloaded', '/search/' => 'preloaded', '/admin/login' => 'preloaded',
            'offline' => 'offline-page', 'fetches' => 0, 'writes' => 0,
        ]);
});

it('writes only public, cookie-free, non-redirected HTML pages to the page cache', function () {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('Node bulunamadı.');
    }

    $probe = sys_get_temp_dir().'/'.uniqid('site-sw-store-', true).'.js';
    file_put_contents($probe, "const listeners = {};\n"
        ."let puts = 0;\n"
        ."global.self = { location: { origin: 'http://site.test' }, addEventListener: (type, fn) => { listeners[type] = fn; } };\n"
        ."global.caches = { match: async () => undefined, keys: async () => [], open: async () => ({ delete: async () => true, put: async () => { puts++; }, keys: async () => [] }) };\n"
        ."global.fetch = async () => { throw new Error('network'); };\n"
        .$this->get('/sw.js')->getContent()."\n"
        ."const reply = (headers, extra = {}) => ({ status: 200, statusText: 'OK', type: 'basic', redirected: false, headers: new Headers(headers), blob: async () => new Blob(['<html></html>']), clone() { return this; }, ...extra });\n"
        ."const html = { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'public, max-age=60' };\n"
        ."const cases = { public: reply(html), private: reply({ ...html, 'cache-control': 'private' }), noStore: reply({ ...html, 'cache-control': 'no-store' }), varyCookie: reply({ ...html, vary: 'Cookie' }), redirected: reply(html, { redirected: true }), json: reply({ ...html, 'content-type': 'application/json' }) };\n"
        ."(async () => { const out = {};\n"
        ."for (const [name, response] of Object.entries(cases)) { const before = puts; const waits = [];\n"
        ."  listeners.fetch({ request: { method: 'GET', mode: 'navigate', url: 'http://site.test/hakkimizda/', headers: new Map() }, preloadResponse: Promise.resolve(response), respondWith: (value) => waits.push(value), waitUntil: (value) => waits.push(value) });\n"
        ."  await waits[0]; await Promise.all(waits); out[name] = puts - before; }\n"
        ."console.log(JSON.stringify(out)); process.exit(0); })();\n");

    try {
        $process = new Process([$node, $probe]);
        $process->run();
    } finally {
        @unlink($probe);
    }

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and(json_decode(trim($process->getOutput()), true))->toBe([
            'public' => 1, 'private' => 0, 'noStore' => 0, 'varyCookie' => 0, 'redirected' => 0, 'json' => 0,
        ]);
});
