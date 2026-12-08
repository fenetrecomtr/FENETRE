<?php

use App\Models\Cms\Author;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Settings\SiteSettings;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Kategori, etiket ve yazar sayfaları: aynı akış bileşeni, ayrı başlık/açıklama; etiket eşiği altında noindex,
| yazar için Person yapısal verisi, yazısı olmayan sayfa 200 + noindex.
*/

beforeEach(function () {
    BlogFixtures::index();
});

/** Kaydın İngilizce site yolu. */
function termPath(object $term): string
{
    return app(SiteUrlGenerator::class)->path($term, 'en');
}

it('lists only the posts of the category, with its name, panel description and the chips marking it current', function () {
    $news = BlogFixtures::category('News');
    $news->setTranslation('description', 'en', 'Company news and releases.')->save();
    $guides = BlogFixtures::category('Guides');
    BlogFixtures::post('in-news', category: $news);
    BlogFixtures::post('in-guides', category: $guides);

    $html = $this->get(termPath($news))->assertOk()->getContent();
    $chips = BlogFixtures::xpath($html)->query('//nav[contains(@class,"ui-chip-group")]//a[@aria-current="true"]');

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain('Post in-news en')->not->toContain('Post in-guides en')
        ->and($html)->toContain('Company news and releases.')
        ->and($chips)->toHaveCount(1)
        ->and(trim(preg_replace('/\s+/', ' ', $chips->item(0)->textContent)))->toBe('News 1')
        ->and(SiteFixtures::canonical($html))->toBe(SiteFixtures::url(termPath($news)))
        ->and(BlogFixtures::graph($html))->toHaveKey('CollectionPage');
});

it('builds the category description from the translation file when the panel left it empty', function () {
    $news = BlogFixtures::category('News');
    BlogFixtures::post('in-news', category: $news);

    $html = $this->get(termPath($news))->assertOk()->getContent();

    expect($html)->toContain('1 post in the News category.');
});

it('marks a tag page noindex below the configured threshold and indexable at or above it', function () {
    $settings = app(SiteSettings::class);
    $settings->tag_min_posts_for_index = 2;
    $settings->save();
    $tag = BlogFixtures::tag('Laravel');
    BlogFixtures::post('one', tags: [$tag]);

    $thin = $this->get(termPath($tag))->assertOk()->getContent();

    BlogFixtures::post('two', tags: [$tag]);

    $enough = $this->get(termPath($tag))->assertOk()->getContent();

    expect($thin)->toContain('noindex')
        ->and($enough)->not->toContain('noindex')
        ->and($enough)->toContain('2 posts tagged Laravel.');
});

it('answers 200 but noindex for a category without posts and 404 beyond the last page', function () {
    $empty = BlogFixtures::category('Empty');

    $html = $this->get(termPath($empty))->assertOk()->getContent();

    expect($html)->toContain('noindex')->toContain('No Posts Yet');

    $this->get(termPath($empty).'?page=2')->assertNotFound();
});

it('renders the author page with a Person node, ProfilePage type, profile links and the author posts only', function () {
    $author = BlogFixtures::author('Jane Doe');
    BlogFixtures::post('by-jane', author: $author);
    BlogFixtures::post('by-nobody');

    $html = $this->get(termPath($author))->assertOk()->getContent();
    $graph = BlogFixtures::graph($html);

    expect($html)->toContain('Post by-jane en')->not->toContain('Post by-nobody en')
        ->and($html)->toContain('Editor')->toContain('Writes about software.')
        ->and($graph)->toHaveKeys(['ProfilePage', 'Person'])
        ->and($graph['Person']['name'])->toBe('Jane Doe')
        ->and($graph['Person']['jobTitle'])->toBe('Editor')
        ->and($graph['Person']['sameAs'])->toBe(['https://example.org/profile'])
        ->and($graph['Person']['url'])->toBe(SiteFixtures::url(termPath($author)));
});

it('hides an inactive author page', function () {
    $author = BlogFixtures::author('Gone Writer');
    $path = termPath($author);
    BlogFixtures::post('by-gone', author: $author);

    Author::query()->whereKey($author->getKey())->first()->update(['is_active' => false]);

    $this->get($path)->assertNotFound();
});

it('uses the term panel seo (title, robots) instead of generated values', function () {
    $news = BlogFixtures::category('News');
    BlogFixtures::post('in-news', category: $news);
    $news->seo()->create(['locale' => 'en', 'title' => 'Panel Title For News', 'description' => 'Panel description.', 'robots_index' => false, 'robots_follow' => true]);

    $html = $this->get(termPath($news))->assertOk()->getContent();

    expect($html)->toContain('<title>Panel Title For News</title>')
        ->and($html)->toContain('name="description" content="Panel description."')
        ->and($html)->toContain('noindex');
});
