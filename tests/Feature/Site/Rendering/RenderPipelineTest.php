<?php

use App\Enums\Cms\MenuItemType;
use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Menu;
use App\Settings\GeneralSettings;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\Sections\SectionMapperRegistry;
use App\Site\Rendering\SiteContext;
use App\Site\Settings\SiteSettings;
use Tests\Feature\Cms\CmsFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Çekirdek render hattı: işleyici -> section eşleyicileri -> ortak sarmalayıcı -> SEO -> sayfa kabuğu -> yanıt başlıkları.
| Eşleyiciler gerçek olanlar yerine test sahteleridir (`tests/Support/Site/Sections`): hat, hangi alanın hangi section'a
| ait olduğundan bağımsız sınanır.
*/

beforeEach(function () {
    app()->instance(SectionMapperRegistry::class, new SectionMapperRegistry(app(), base_path('tests/Support/Site/Sections'), 'Tests\\Support\\Site\\Sections'));
});

/** Bir bloğu Builder biçiminde üretir. */
function block(string $type, array $data = []): array
{
    return ['type' => $type, 'data' => $data];
}

it('renders blocks in order through the mappers, skipping unmapped types and empty output', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [
        block('rich_text', ['text' => 'ilk']),
        block('unknown_block', ['text' => 'yok']),
        block('rich_text', ['text' => 'son']),
    ]);

    $html = $this->get('/about/')->assertOk()->getContent();

    expect($html)->toContain('<p class="rich">ilk</p>')->toContain('<p class="rich">son</p>')
        ->not->toContain('yok')
        ->and(strpos($html, '<p class="rich">ilk'))->toBeLessThan(strpos($html, '<p class="rich">son'))
        ->and(substr_count($html, 'class="ui-block"'))->toBe(2);
});

it('applies the shared block fields in one place: anchor, spacing and tone', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [
        block('rich_text', ['text' => 'a', 'anchor' => 'sec-1', 'spacing' => 'lg', 'background' => 'muted']),
        block('rich_text', ['text' => 'b', 'background' => 'dark', 'spacing' => 'bogus']),
    ]);

    $html = $this->get('/about/')->getContent();

    expect($html)->toContain('<div class="ui-block" id="sec-1" data-spacing="lg" data-tone="muted">')
        ->toContain('<div class="ui-block" data-spacing="md" data-tone="brand">');
});

it('hides blocks outside their visibility window but shows them in preview', function () {
    $context = new SiteContext('tr', 'x');
    $preview = new SiteContext('tr', 'x', preview: true);
    $blocks = [
        block('rich_text', ['text' => 'bitti', 'visible_until' => now()->subDay()->toIso8601String()]),
        block('rich_text', ['text' => 'baslamadi', 'visible_from' => now()->addDay()->toIso8601String()]),
        block('rich_text', ['text' => 'aktif', 'visible_from' => now()->subDay()->toIso8601String(), 'visible_until' => now()->addDay()->toIso8601String()]),
    ];

    $live = (string) app(BlockRenderer::class)->render($blocks, $context);
    $draft = (string) app(BlockRenderer::class)->render($blocks, $preview);

    expect($live)->toContain('aktif')->not->toContain('bitti')->not->toContain('baslamadi')
        ->and($draft)->toContain('aktif')->toContain('bitti')->toContain('baslamadi');
});

it('emits exactly one h1: the page heading, or the entry block when it renders one', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [block('rich_text', ['text' => 'govde'])]);
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [block('hero', ['text' => 'Karsilama']), block('rich_text', ['text' => 'govde'])]);

    $plain = $this->get('/about/')->getContent();
    $withHero = $this->get('/contact/')->getContent();

    expect(SiteFixtures::h1Count($plain))->toBe(1)->and($plain)->toContain('ui-page-header-title')
        ->and(SiteFixtures::h1Count($withHero))->toBe(1)->and($withHero)->toContain('<h1 class="hero">Karsilama</h1>')->not->toContain('ui-page-header-title');
});

it('builds the whole head from the panel SEO row with no values of its own', function () {
    $page = SiteFixtures::everywhere(PageKind::About, 'about', [block('rich_text', ['text' => 'x'])]);
    $page->seo()->create([
        'locale' => 'tr', 'title' => 'Özel SEO Başlığı', 'description' => 'Özel açıklama', 'canonical_url' => 'https://baska.example.org/kaynak',
        'og_title' => 'Paylaşım Başlığı', 'twitter_card' => 'summary', 'robots_index' => false, 'robots_follow' => false, 'robots_extra' => ['noarchive'],
        'schema_type' => 'AboutPage',
        'schema_custom_jsonld' => json_encode(['@context' => 'https://schema.org', '@type' => 'Thing', '@id' => 'https://example.org/#thing', 'name' => 'Elle']),
    ]);

    $html = $this->get('/about/')->assertOk()->getContent();

    expect($html)->toContain('<title>Özel SEO Başlığı</title>')
        ->toContain('<meta name="description" content="Özel açıklama">')
        ->toContain('<link rel="canonical" href="https://baska.example.org/kaynak">')
        ->toContain('content="Paylaşım Başlığı"')
        ->toContain('<meta name="twitter:card" content="summary">')
        ->toContain('noindex,nofollow')->toContain('noarchive');

    // noindex sayfa yapısal veri taşımaz; indekslenen sayfada tür ve elle girilen düğüm yer alır.
    expect($html)->not->toContain('application/ld+json');

    $page->seo()->where('locale', 'tr')->update(['robots_index' => true, 'robots_follow' => true]);
    $indexed = $this->get('/about/')->getContent();

    expect($indexed)->toContain('"AboutPage"')->toContain('https://example.org/#thing')->not->toContain('noindex');
});

it('writes a reciprocal hreflang set and honours hreflang exclusion per language', function () {
    $page = SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about', 'de' => 'ueber-uns']);

    $html = $this->get('/hakkimizda/')->getContent();
    $hreflangs = SiteFixtures::hreflangs($html);

    expect($hreflangs)->toHaveKeys(['tr', 'en', 'de', 'x-default'])
        ->and($hreflangs['tr'])->toBe(SiteFixtures::url('/hakkimizda/'))
        ->and($hreflangs['en'])->toBe(SiteFixtures::url('/en/about/'))
        ->and($hreflangs['x-default'])->toBe($hreflangs['tr']);

    $page->seo()->create(['locale' => 'de', 'hreflang_exclude' => true]);

    expect(SiteFixtures::hreflangs($this->get('/hakkimizda/')->getContent()))->not->toHaveKey('de');
});

it('adds breadcrumbs for nested pages from the page hierarchy and the panel breadcrumb title', function () {
    $parent = CmsFixtures::page(PageKind::Standard, ['tr' => 'ust']);
    $child = CmsFixtures::page(PageKind::Standard, ['tr' => 'alt'], parent: $parent);
    $parent->seo()->create(['locale' => 'tr', 'breadcrumb_title' => 'Üst Özel']);

    $html = $this->get('/ust/alt/')->assertOk()->getContent();

    expect($html)->toContain('BreadcrumbList')->toContain('Üst Özel')->toContain('ui-breadcrumb');
});

it('takes the brand, menus, language switcher and footer from the panel data', function () {
    $general = app(GeneralSettings::class);
    $general->site_name = 'Acme Portal';
    $general->save();

    $about = SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);
    SiteFixtures::everywhere(PageKind::Home, '');

    $menu = Menu::factory()->create(['key' => MenuKey::Header, 'name' => 'Üst']);
    $menu->items()->create(['type' => MenuItemType::Page, 'target_id' => $about->getKey(), 'label' => ['tr' => 'Biz Kimiz'], 'sort_order' => 1]);
    $menu->items()->create(['type' => MenuItemType::Url, 'url' => 'https://dis.example.org/x', 'label' => ['tr' => 'Dış Bağ'], 'sort_order' => 2, 'open_new_tab' => true]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('Acme Portal')
        ->toContain('href="/hakkimizda/"')->toContain('Biz Kimiz')
        ->toContain('href="https://dis.example.org/x"')->toContain('rel="noopener')
        ->toContain('hreflang="en"')->toContain('href="/en/"')
        ->toContain((string) now()->year);
});

it('falls back to the system pages in the menu until the panel menu has items and hides unpublished targets', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']);
    CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda'], published: false);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('href="/iletisim/"')->not->toContain('href="/hakkimizda/"');
});

it('sends cache lifetimes from the site settings and answers conditional requests with 304', function () {
    $settings = app(SiteSettings::class);
    $settings->cache_max_age = 120;
    $settings->cache_swr = 600;
    $settings->save();
    SiteFixtures::everywhere(PageKind::About, 'about', [block('rich_text', ['text' => 'x'])]);

    $response = $this->get('/about/')->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('max-age=120')->toContain('stale-while-revalidate=600')->toContain('public')
        ->and($response->headers->get('Vary'))->toContain('Accept')
        ->and($response->headers->get('Content-Language'))->toBe('tr')
        ->and($response->headers->get('Last-Modified'))->not->toBeNull();

    $this->get('/about/', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
});

it('links the markdown twin from the head and the Link header only for indexable pages', function () {
    $page = SiteFixtures::everywhere(PageKind::About, 'about');

    $response = $this->get('/about/')->assertOk();

    expect($response->getContent())->toContain('<link rel="alternate" type="text/markdown" href="'.SiteFixtures::url('/about.md').'">')
        ->and((string) $response->headers->get('Link'))->toContain('rel="alternate"')->toContain('text/markdown');

    $page->seo()->create(['locale' => 'tr', 'robots_index' => false]);

    $hidden = $this->get('/about/')->assertOk();

    expect($hidden->getContent())->not->toContain('text/markdown')->and($hidden->headers->has('Link'))->toBeFalse();
});

it('keeps hardcoded brand names out of the rendered chrome: the name comes from the settings', function () {
    $general = app(GeneralSettings::class);
    $general->site_name = 'Zeta Yazılım';
    $general->brand_name = 'Zeta';
    $general->save();
    SiteFixtures::everywhere(PageKind::Home, '');

    $html = $this->get('/')->getContent();

    expect($html)->toContain('Zeta Yazılım')->not->toContain('FENETRE');
});

it('serves site pages under the static strict CSP: no nonce, no inline script or style', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    $response = $this->get('/')->assertOk();
    $csp = (string) $response->headers->get('Content-Security-Policy');
    $scripts = preg_match_all('#<script(?![^>]*\bsrc=)(?![^>]*type="application/(?:ld\+)?json")[^>]*>#', $response->getContent());

    expect($csp)->toContain("script-src 'self'")->not->toContain('nonce-')->not->toContain('unsafe-inline')
        ->and($scripts)->toBe(0)
        ->and($response->getContent())->not->toContain(' style="');
});
