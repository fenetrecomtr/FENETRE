<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Screenshot;
use App\Settings\SeoSettings;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Str;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;

/** Haritadaki `<loc>` adreslerini döndürür. */
function sitemapLocs(string $xml): array
{
    preg_match_all('#<loc>([^<]+)</loc>#', $xml, $matches);

    return $matches[1];
}

it('lists localized parts in the index with the real last modification time', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

    expect(sitemapLocs($xml))->toContain(SiteFixtures::url('/sitemaps/tr-page-1.xml'))
        ->toContain(SiteFixtures::url('/sitemaps/nl-page-1.xml'))
        ->and($xml)->toContain('<lastmod>')
        ->and($xml)->not->toContain('-post-');
});

it('writes every page with hreflang alternates, x-default and an honest lastmod', function () {
    $this->travelTo(now()->addDay());
    $modified = now()->subMinute()->toIso8601String();
    SiteFixtures::everywhere(PageKind::About, 'about');
    $xml = $this->get('/sitemaps/en-page-1.xml')->assertOk()->getContent();

    expect(sitemapLocs($xml))->toBe([SiteFixtures::url('/en/about/')])
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="tr" href="'.SiteFixtures::url('/about/').'"/>')
        ->and($xml)->toContain('hreflang="x-default" href="'.SiteFixtures::url('/about/').'"')
        ->and($xml)->toContain('hreflang="en" href="'.SiteFixtures::url('/en/about/').'"')
        ->and($xml)->toContain('<lastmod>'.$modified.'</lastmod>');
});

it('covers posts, categories, tags and authors and skips thin tag and author pages', function () {
    BlogFixtures::index();
    $category = BlogFixtures::category('News');
    $busy = BlogFixtures::tag('Busy');
    $quiet = BlogFixtures::tag('Quiet');
    $author = BlogFixtures::author('Jane Doe');
    BlogFixtures::post('first', now()->subDay(), $category, $author, [$busy]);
    BlogFixtures::post('second', now()->subHours(2), $category, null, [$busy, $quiet]);

    $settings = app(SiteSettings::class);
    $settings->tag_min_posts_for_index = 2;
    $settings->save();

    $post = sitemapLocs($this->get('/sitemaps/en-post-1.xml')->getContent());
    $tags = sitemapLocs($this->get('/sitemaps/en-tag-1.xml')->getContent());
    $category = sitemapLocs($this->get('/sitemaps/en-category-1.xml')->getContent());

    expect($post)->toHaveCount(2)
        ->and($tags)->toBe([SiteFixtures::url('/en/blog/tag/busy/')])
        ->and($category)->toHaveCount(1)
        ->and($this->get('/sitemaps/en-author-1.xml')->status())->toBe(404);
});

it('excludes noindex, sitemap-excluded, canonical-elsewhere and utility pages and honours hreflang exclusion', function () {
    $hidden = SiteFixtures::everywhere(PageKind::Standard, 'hidden');
    $hidden->seo()->create(['locale' => 'en', 'robots_index' => false]);
    $out = SiteFixtures::everywhere(PageKind::Standard, 'out');
    $out->seo()->create(['locale' => 'en', 'sitemap_include' => false]);
    $moved = SiteFixtures::everywhere(PageKind::Standard, 'moved');
    $moved->seo()->create(['locale' => 'en', 'canonical_url' => 'https://other.example.org/page']);
    SiteFixtures::everywhere(PageKind::Search, 'search');
    $kept = SiteFixtures::everywhere(PageKind::Standard, 'kept');
    $kept->seo()->create(['locale' => 'de', 'hreflang_exclude' => true, 'sitemap_priority' => 0.8, 'sitemap_changefreq' => 'weekly']);

    $en = $this->get('/sitemaps/en-page-1.xml')->getContent();
    $de = $this->get('/sitemaps/de-page-1.xml')->getContent();

    expect(sitemapLocs($en))->toBe([SiteFixtures::url('/en/kept/')])
        ->and($en)->not->toContain('hreflang="de"')
        ->and($de)->toContain('<priority>0.8</priority>')->toContain('<changefreq>weekly</changefreq>')
        ->and(Str::before(Str::after($de, '<loc>'.SiteFixtures::url('/de/kept/').'</loc>'), '</url>'))->not->toContain('xhtml:link')
        ->and($this->get('/sitemaps/en-page-9.xml')->status())->toBe(404);
});

it('is empty for a site-wide noindex and refreshes when content changes', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    $first = $this->get('/sitemaps/tr-page-1.xml')->getContent();

    SiteFixtures::everywhere(PageKind::Standard, 'extra');
    SeoEpoch::bump();
    $second = $this->get('/sitemaps/tr-page-1.xml')->getContent();

    expect(sitemapLocs($first))->toHaveCount(1)->and(sitemapLocs($second))->toHaveCount(2);

    $seo = app(SeoSettings::class);
    $seo->noindex_site = true;
    $seo->save();
    SeoEpoch::bump();

    expect(sitemapLocs($this->get('/sitemap.xml')->getContent()))->toBe([]);
});

it('answers conditional requests with 304 and is announced by robots.txt', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    $response = $this->get('/sitemap.xml')->assertOk();

    $this->get('/sitemap.xml', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.SiteFixtures::url('/sitemap.xml'), false);
});

it('adds the social image of a page as an image sitemap entry', function () {
    $page = SiteFixtures::everywhere(PageKind::About, 'about');
    $media = Screenshot::factory()->create()
        ->addMediaFromString('png-bytes')->usingFileName('share.png')->toMediaCollection('cms-screenshots');
    $page->seo()->create(['locale' => 'en', 'og_image_media_id' => $media->getKey()]);

    $xml = $this->get('/sitemaps/en-page-1.xml')->getContent();

    expect($xml)->toContain('<image:image>')->toContain('share.png');
});
