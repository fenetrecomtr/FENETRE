<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\PageTranslation;
use Illuminate\Http\Request;
use Tests\Feature\Site\SiteFixtures;

it('serves the published page as markdown with noindex and a canonical link to the html page', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [['type' => 'rich_text', 'data' => ['body' => '<h2>Biz</h2><p>Metin <strong>kalın</strong></p>']]]);

    $response = $this->get('/about.md')->assertOk();

    expect((string) $response->headers->get('Content-Type'))->toContain('text/markdown')
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex')
        ->and((string) $response->headers->get('Link'))->toBe('<'.SiteFixtures::url('/about/').'>; rel="canonical"')
        ->and($response->getContent())->toStartWith('# About tr')->toContain('Biz')->toContain('**kalın**');
});

it('serves the language root twin and answers 304 to a matching validator', function () {
    SiteFixtures::everywhere(PageKind::Home, 'home');

    $first = $this->get('/en/index.md')->assertOk();

    $this->get('/en/index.md', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
});

it('has no twin for drafts, missing pages, utility pages or noindex content', function () {
    SiteFixtures::everywhere(PageKind::Search, 'search');
    SiteFixtures::everywhere(PageKind::About, 'about');
    $draft = SiteFixtures::page(PageKind::Standard, ['tr' => 'taslak']);
    $noindex = SiteFixtures::page(PageKind::Standard, ['tr' => 'gizli']);
    PageTranslation::query()->where('page_id', $draft->getKey())->update(['status' => 'draft']);
    $noindex->seo()->create(['locale' => 'tr', 'robots_index' => false]);

    $this->get('/about.md')->assertOk();
    $this->get('/yok.md')->assertNotFound();
    $this->get('/search.md')->assertNotFound();
    $this->get('/zz/about.md')->assertNotFound();
    $this->get('/taslak.md')->assertNotFound();
    $this->get('/gizli.md')->assertNotFound();
});

it('points llms.txt page links at the markdown twins', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $body = $this->get('/llms.txt')->assertOk()->getContent();

    expect($body)->toContain('('.SiteFixtures::url('/about.md').')');
});

it('cites the html page, not the twin, as the llms-full source', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $full = $this->get('/llms-full.txt')->assertOk()->getContent();

    // llms-full kaynağı HTML sayfasıdır (kanonik), ikizi değil.
    expect($full)->toContain('Source: '.SiteFixtures::url('/about/'))->not->toContain('Source: '.SiteFixtures::url('/about.md'));
});

it('rejects non-canonical twin addresses with a trailing slash or an empty name', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    // Test istemcisi adresin sonundaki eğik çizgileri kırptığı için eğik çizgili adres çekirdeğe doğrudan verilir.
    expect(app()->handle(Request::create('/about.md/'))->getStatusCode())->toBe(404);

    $this->get('/about/.md')->assertNotFound();
    $this->get('/about.md')->assertOk();
});
