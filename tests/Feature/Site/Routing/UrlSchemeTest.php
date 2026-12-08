<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\NotFoundHit;
use App\Site\Exceptions\InvalidSlugException;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Routing\SlugGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Cms\CmsFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Genel site adres şeması: ana dil öneksiz, diğer diller önekli; kanonik adres küçük harfli ve sonu `/`; eğik çizgisiz istek
| yönlendirilmeden aynı sayfayı sunar, büyük harfli ve çift eğik çizgili istek 404 verir; dosya benzeri yollar veritabanına inmeden 404 verir;
| Markdown ikizleri `.md` ve `Accept` ile sunulur.
*/

it('builds paths for every locale: default unprefixed, others prefixed, always ending in a slash', function (string $locale, string $path, string $expected) {
    expect(app(SiteUrlPolicy::class)->path($locale, $path))->toBe($expected);
})->with([
    ['tr', '', '/'],
    ['tr', 'iletisim', '/iletisim/'],
    ['tr', '/iletisim/', '/iletisim/'],
    ['en', '', '/en/'],
    ['en', 'contact', '/en/contact/'],
    ['de', 'blog/yazi', '/de/blog/yazi/'],
    ['en', 'blog/feed.xml', '/en/blog/feed.xml'],
]);

it('builds markdown twin paths', function (string $locale, string $path, string $expected) {
    expect(app(SiteUrlPolicy::class)->markdownPath($locale, $path))->toBe($expected);
})->with([
    ['tr', '', '/index.md'],
    ['tr', 'iletisim', '/iletisim.md'],
    ['en', '', '/en/index.md'],
    ['en', 'contact', '/en/contact.md'],
]);

it('splits a request path into locale and path, case insensitively and without redirects', function (string $request, string $locale, string $path) {
    expect(app(SiteUrlPolicy::class)->split($request))->toBe([$locale, $path]);
})->with([
    ['/', 'tr', ''],
    ['', 'tr', ''],
    ['iletisim', 'tr', 'iletisim'],
    ['/Iletisim/', 'tr', 'iletisim'],
    ['en', 'en', ''],
    ['/en/', 'en', ''],
    ['/EN/Contact', 'en', 'contact'],
    ['//de//blog//', 'de', 'blog'],
    ['tr/iletisim', 'tr', 'tr/iletisim'],
    ['english', 'tr', 'english'],
]);

it('serves alternative spellings of an address directly with the same page and never redirects', function (string $url) {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    $response = $this->get($url)->assertOk();

    expect($response->headers->has('Location'))->toBeFalse()
        ->and(SiteFixtures::canonical($response->getContent()))->toBeIn([SiteFixtures::url('/hakkimizda/'), SiteFixtures::url('/en/about/')]);
})->with(['/hakkimizda', '/hakkimizda/', '/en/about', '/en/about/']);

it('answers duplicate spellings (double slash, upper case) with 404 instead of serving the page twice', function (string $url) {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    // Test istemcisi adresin sonundaki eğik çizgileri kırptığı için istek çekirdeğe doğrudan verilir.
    $response = app()->handle(Request::create($url));

    expect($response->getStatusCode())->toBe(404);
})->with(['/Hakkimizda/', '/HAKKIMIZDA', '//hakkimizda//', '/hakkimizda//', '/EN/About/', '/en//about/']);

it('uses the canonical address with a trailing slash in the head, whatever spelling was requested', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    expect(SiteFixtures::canonical($this->get('/hakkimizda')->getContent()))->toBe(SiteFixtures::url('/hakkimizda/'))
        ->and(SiteFixtures::canonical($this->get('/en/about')->getContent()))->toBe(SiteFixtures::url('/en/about/'));
});

it('treats the former default language prefix as an ordinary path segment: 404', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);

    $this->get('/tr/hakkimizda/')->assertNotFound();
    $this->get('/tr/')->assertNotFound();
});

it('answers file-like paths with 404 before touching the path index', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    foreach (['/logo.png', '/en/app.js', '/a/b/c.map'] as $url) {
        $this->get($url)->assertNotFound();
    }

    expect(array_filter($queries, fn (string $sql): bool => str_contains($sql, 'site_routes')))->toBe([])
        ->and(NotFoundHit::query()->count())->toBe(0);
});

it('redirects an old slug to the canonical address in the new scheme', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);
    $page->translationFor('en')->update(['slug' => 'about-us']);

    $this->get('/en/about/')->assertRedirect('/en/about-us/')->assertStatus(301);
    $this->get('/en/about')->assertRedirect('/en/about-us/')->assertStatus(301);
});

it('generates addresses for named site routes in each locale', function () {
    $urls = app(SiteUrlGenerator::class);

    expect($urls->route('site.search', 'tr'))->toBe('/search/')
        ->and($urls->route('site.search', 'en'))->toBe('/en/search/')
        ->and($urls->route('site.search', 'de', ['q' => 'erp']))->toBe('/de/search/?q=erp')
        ->and($urls->route('site.forms.thanks', 'fr', ['form' => 'contact']))->toBe('/fr/forms/thanks/contact/')
        ->and($urls->route('site.blog.feed', 'tr', ['blogPath' => 'blog']))->toBe('/blog/feed.xml')
        ->and($urls->route('site.blog.feed', 'en', ['blogPath' => 'blog']))->toBe('/en/blog/feed.xml')
        ->and($urls->route('site.no_such_route', 'en'))->toBe('/en/');
});

it('registers every site route twice: unprefixed default language and prefixed other languages', function () {
    foreach (['site.search', 'site.search.suggest', 'site.forms.submit', 'site.forms.token', 'site.forms.thanks', 'site.blog.feed'] as $name) {
        expect(Route::has($name))->toBeTrue("{$name}")->and(Route::has($name.'.localized'))->toBeTrue("{$name}.localized");
        expect(Route::getRoutes()->getByName($name)->uri())->not->toStartWith('{siteLocale}')
            ->and(Route::getRoutes()->getByName($name.'.localized')->uri())->toStartWith('{siteLocale}');
    }

    $this->get('/tr/search/')->assertNotFound();
});

it('reserves the first segments of technical routes and the markdown root slug', function (string $segment) {
    expect((new SlugGuard)->isReserved($segment))->toBeTrue()
        ->and(fn () => (new SlugGuard)->assertPathAllowed($segment))->toThrow(InvalidSlugException::class);
})->with(['admin', 'api', 'search', 'forms', 'index', 'billing', 'checkout', 'pay', 'status', 'support', 'sitemaps', '_preview']);

it('serves markdown twins at .md addresses for the default language, other languages and both roots', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about'], [['type' => 'rich_text', 'data' => ['body' => '<p>Metin</p>']]]);
    SiteFixtures::everywhere(PageKind::Home, '');

    foreach (['/hakkimizda.md', '/en/about.md', '/index.md', '/en/index.md'] as $url) {
        $response = $this->get($url)->assertOk();

        expect((string) $response->headers->get('Content-Type'))->toContain('text/markdown')
            ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex')
            ->and((string) $response->headers->get('Link'))->toContain('rel="canonical"')
            ->and($response->headers->get('Vary'))->toContain('Accept');
    }

    $this->get('/Hakkimizda.md')->assertNotFound();
    $this->get('/yok.md')->assertNotFound();
    $this->get('/tr/hakkimizda.md')->assertNotFound();
});

it('negotiates markdown on the html address from the Accept header', function (string $accept, bool $markdown) {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    $response = $this->get('/hakkimizda/', ['Accept' => $accept])->assertOk();

    expect(str_contains((string) $response->headers->get('Content-Type'), 'text/markdown'))->toBe($markdown)
        ->and($response->headers->get('Vary'))->toContain('Accept');

    if ($markdown) {
        expect($response->headers->get('X-Robots-Tag'))->toBe('noindex')
            ->and((string) $response->headers->get('Link'))->toContain(SiteFixtures::url('/hakkimizda/'));
    }
})->with([
    'markdown only' => ['text/markdown', true],
    'markdown preferred' => ['text/markdown, text/html;q=0.5', true],
    'html preferred' => ['text/html, text/markdown;q=0.5', false],
    'equal quality, html first' => ['text/html, text/markdown', false],
    'browser' => ['text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', false],
    'wildcard' => ['*/*', false],
    'markdown refused' => ['text/markdown;q=0', false],
]);

it('answers a conditional markdown request with 304 on both gates', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);

    foreach ([['/hakkimizda.md', []], ['/hakkimizda/', ['Accept' => 'text/markdown']]] as [$url, $headers]) {
        $first = $this->get($url, $headers)->assertOk();

        $this->get($url, [...$headers, 'If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
    }
});

it('gives every markdown address its own noindex and canonical link, so no twin competes with the html page', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);

    $response = $this->get('/hakkimizda.md');

    expect((string) $response->headers->get('Link'))->toBe('<'.SiteFixtures::url('/hakkimizda/').'>; rel="canonical"');
});

it('hands the language to controllers as the first route parameter on both the unprefixed and prefixed registration', function () {
    SiteFixtures::everywhere(PageKind::BlogIndex, 'blog');

    $default = $this->get('/forms/token/contact')->assertOk()->json('token');
    $english = $this->get('/en/forms/token/contact')->assertOk()->json('token');

    expect($default)->toBeString()->not->toBeEmpty()->and($english)->toBeString()->not->toBe($default);

    $this->get('/blog/feed.xml')->assertOk()->assertHeader('Content-Language', 'tr');
    $this->get('/en/blog/feed.xml')->assertOk()->assertHeader('Content-Language', 'en');
    $this->get('/tr/blog/feed.xml')->assertNotFound();
});
