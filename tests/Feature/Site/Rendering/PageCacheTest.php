<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Menu;
use App\Models\Cms\PageTranslation;
use App\Settings\GeneralSettings;
use App\Site\Rendering\Cache\PageCache;
use App\Site\Settings\SiteSettings;
use App\Support\Lang\OverrideStore;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\SiteFixtures;

/*
| Sunucu tarafı sayfa önbelleği (`PageCache` + `ServeSitePageCache`): anahtar içerik/menü/ayar/çeviri sayacına bağlıdır;
| değişiklik anında eski girdiyi erişilemez kılar, elle silme gerekmez.
*/

beforeEach(function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
});

it('serves the second request from the cache with identical validators', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $first = $this->get('/about/')->assertOk();
    $second = $this->get('/about/')->assertOk();

    expect($first->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($second->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($second->getContent())->toBe($first->getContent())
        ->and($second->headers->get('ETag'))->toBe($first->headers->get('ETag'))
        ->and($second->headers->get('Cache-Control'))->toBe($first->headers->get('Cache-Control'))
        ->and($second->headers->get('Content-Language'))->toBe('tr');

    $this->get('/about/', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
});

it('shares one entry between the slashed and slashless spelling of the same address', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/about/');

    expect($this->get('/about')->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($this->get('/en/about/')->headers->get('X-Page-Cache'))->toBe('miss');
});

it('keeps html and markdown of the same address in separate entries', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $html = $this->get('/about/');
    $markdown = $this->get('/about/', ['Accept' => 'text/markdown']);
    $markdownAgain = $this->get('/about/', ['Accept' => 'text/markdown']);

    expect($markdown->headers->get('X-Page-Cache'))->toBe('miss')
        ->and((string) $markdown->headers->get('Content-Type'))->toContain('text/markdown')
        ->and($markdownAgain->headers->get('X-Page-Cache'))->toBe('hit')
        ->and((string) $markdownAgain->headers->get('Content-Type'))->toContain('text/markdown')
        ->and((string) $html->headers->get('Content-Type'))->toContain('text/html');
});

it('keeps entries of different origins apart because asset addresses derive from the request', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/about/');

    expect($this->get('https://baska.example.org/about/')->headers->get('X-Page-Cache'))->toBe('miss');
});

it('stops serving an entry as soon as content, menus, site settings or translations change', function (Closure $change) {
    SiteFixtures::everywhere(PageKind::About, 'about');
    $this->get('/about/');
    expect($this->get('/about/')->headers->get('X-Page-Cache'))->toBe('hit');

    $change();

    expect($this->get('/about/')->headers->get('X-Page-Cache'))->toBe('miss');
})->with([
    'page content' => [fn () => PageTranslation::query()->where('locale', 'tr')->first()->update(['title' => 'Yeni Başlık'])],
    'menu' => [fn () => Menu::factory()->create()],
    'general settings' => [function (): void {
        $general = app(GeneralSettings::class);
        $general->site_name = 'Başka Ad';
        $general->save();
    }],
    'site settings' => [function (): void {
        $settings = app(SiteSettings::class);
        $settings->cache_max_age = 999;
        $settings->save();
    }],
    'translation override' => [fn () => app(OverrideStore::class)->put('tr', 'ds', 'home', 'Giriş')],
]);

it('bypasses the cache for unknown query parameters and never stores responses that are not 200', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    expect($this->get('/about/?utm=x')->headers->has('X-Page-Cache'))->toBeFalse()
        ->and($this->get('/yok/')->assertNotFound()->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($this->get('/yok/')->assertNotFound()->headers->get('X-Page-Cache'))->toBe('miss');

    // Sayfalanmayan adreste `?page` yoktur (404) ve hiçbir girdi yazılmaz.
    expect($this->get('/about/?page=2')->assertNotFound()->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($this->get('/about/?page=2')->assertNotFound()->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($this->get('/about/')->headers->get('X-Page-Cache'))->toBe('miss');
});

it('ignores tracking parameters when deciding whether an entry may be served from the cache', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/about/')->assertOk();

    expect($this->get('/about/?utm_source=a&gclid=b&fbclid=c')->assertOk()->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($this->get('/about/?r=1')->assertOk()->headers->get('X-Page-Cache'))->toBeNull();
});

it('does nothing when the cache is switched off', function () {
    config(['site.page_cache.enabled' => false]);
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/about/');

    expect($this->get('/about/')->headers->has('X-Page-Cache'))->toBeFalse();
});

it('builds keys from the counter, so a bump alone invalidates every entry', function () {
    $cache = app(PageCache::class);
    $before = $cache->key('html', 'https://a.test', 'tr', 'x', 1);

    SeoEpoch::bump();

    expect($cache->key('html', 'https://a.test', 'tr', 'x', 1))->not->toBe($before)
        ->and($cache->key('html', 'https://a.test', 'tr', 'x', 1))->toBe($cache->key('html', 'https://a.test', 'tr', 'x', 1));
});

it('builds keys from the cache generation, so raising it discards every earlier entry', function () {
    $cache = app(PageCache::class);
    $before = $cache->key('html', 'https://a.test', 'tr', 'x', 1);

    config(['site.page_cache.generation' => config('site.page_cache.generation') + 1]);

    expect($cache->key('html', 'https://a.test', 'tr', 'x', 1))->not->toBe($before);
});

it('warms the cache from the sitemap addresses and reports a clean run', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    SiteFixtures::everywhere(PageKind::Home, '');

    $locale = app()->getLocale();

    $this->artisan('site:warm')->assertSuccessful();

    // Isıtılan son dil komutun kendi çıktısına sızmaz.
    expect(app()->getLocale())->toBe($locale);

    expect($this->get('/about/')->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($this->get('/en/about/')->headers->get('X-Page-Cache'))->toBe('hit');
});

it('warms the entries a visitor reads when the site address carries a port', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    SiteFixtures::everywhere(PageKind::Home, '');
    config(['app.url' => 'http://site.test:8080']);
    app(GeneralSettings::class)->fill(['site_url' => null])->save();

    $this->artisan('site:warm')->assertSuccessful();

    expect($this->get('http://site.test:8080/about/')->headers->get('X-Page-Cache'))->toBe('hit');
});

it('sends no session cookie on cached public pages', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/about/');

    expect($this->get('/about/')->headers->getCookies())->toBe([]);
});

it('exposes the translation override store as a counter source', function () {
    $before = SeoEpoch::current();

    app(OverrideStore::class)->flush();

    expect(SeoEpoch::current())->toBeGreaterThan($before);
});

it('never lets a cold HEAD request leave an empty page behind', function (array $headers) {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->call('HEAD', '/about/', server: $this->transformHeadersToServerVars($headers))->assertOk();
    $first = $this->get('/about/', $headers)->assertOk();
    $second = $this->get('/about/', $headers)->assertOk();

    expect($first->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($first->getContent())->not->toBe('')
        ->and($second->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($second->getContent())->toBe($first->getContent());

    // Var olan girdi HEAD isteğine de sunulur.
    expect($this->call('HEAD', '/about/', server: $this->transformHeadersToServerVars($headers))->headers->get('X-Page-Cache'))->toBe('hit');
})->with([
    'html' => [[]],
    'markdown' => [['Accept' => 'text/markdown']],
]);

it('refuses to store an empty body', function () {
    app(PageCache::class)->put('page:empty', '', ['Content-Type' => 'text/html']);

    expect(app(PageCache::class)->get('page:empty'))->toBeNull();
});

it('keys entries by application version and speculation rules so a new release never serves the old pages', function (Closure $change) {
    $key = fn (): string => app(PageCache::class)->key('html', 'http://localhost', 'tr', 'about/', 1);
    $before = $key();

    $change();

    expect($key())->not->toBe($before);
})->with([
    'version' => [fn () => config(['version.current' => '999.0.0'])],
    'speculation rules' => [fn () => config(['site.reserved_segments' => [...config('site.reserved_segments'), 'yeni-uc']])],
]);

it('rejects an unsupported warm locale before touching the cache', function () {
    $this->artisan('site:warm', ['--locale' => 'xx', '--fresh' => true])->assertFailed();
});
