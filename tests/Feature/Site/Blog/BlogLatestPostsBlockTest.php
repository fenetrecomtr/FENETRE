<?php

use App\Enums\Cms\PageKind;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\SiteContext;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| `latest_posts` bloğu: blog-feed section'ı olarak en yeni yazılar, kategori/etiket süzgeci, adet sınırı, boşsa sessiz.
*/

beforeEach(function () {
    BlogFixtures::index();
});

/** Bloğu verilen veriyle ve dille çizer. */
function latestPosts(array $data, string $locale = 'en'): string
{
    return (string) app(BlockRenderer::class)->render([['type' => 'latest_posts', 'data' => $data]], new SiteContext($locale, ''));
}

it('renders the newest posts as the blog feed section with a link to the blog index', function () {
    BlogFixtures::post('older', now()->subDays(3));
    BlogFixtures::post('newer', now()->subDay());

    $html = latestPosts(['title' => 'From The Blog', 'count' => 3]);

    expect($html)->toContain('data-section="blog-feed"')->toContain('From The Blog')
        ->and(strpos($html, 'Post newer en'))->toBeLessThan(strpos($html, 'Post older en'))
        ->and($html)->toContain('href="/en/blog/"');
});

it('uses the translated default title when the block has none', function () {
    BlogFixtures::post('only');

    expect(latestPosts([]))->toContain('Latest Posts')
        ->and(latestPosts([], 'tr'))->toContain('Son Yazılar');
});

it('puts a featured post on the left and limits the count', function () {
    BlogFixtures::post('a', now()->subDays(1));
    BlogFixtures::post('star', now()->subDays(5), featured: true);
    BlogFixtures::post('b', now()->subDays(2));

    $html = latestPosts(['count' => 3]);
    $featured = BlogFixtures::xpath($html)->query('//article[contains(@class,"ui-blog-feed-featured")]//a');

    expect($featured->item(0)->getAttribute('href'))->toBe('/en/blog/star/')
        ->and(BlogFixtures::xpath($html)->query('//article[contains(@class,"ui-blog-feed-entry")]'))->toHaveCount(2)
        ->and(latestPosts(['count' => 1]))->not->toContain('Post b en');
});

it('filters by category and tag and prints nothing when no post matches', function () {
    $news = BlogFixtures::category('News');
    $tag = BlogFixtures::tag('Laravel');
    BlogFixtures::post('in-news', category: $news);
    BlogFixtures::post('tagged', tags: [$tag]);
    BlogFixtures::post('plain');

    expect(latestPosts(['category_id' => $news->getKey()]))->toContain('Post in-news en')->not->toContain('Post tagged en')
        ->and(latestPosts(['tag_id' => $tag->getKey()]))->toContain('Post tagged en')->not->toContain('Post in-news en')
        ->and(latestPosts(['category_id' => $news->getKey(), 'tag_id' => $tag->getKey()]))->toBe('');
});

it('shows only posts that are published in the page language', function () {
    BlogFixtures::post('only-turkish', locales: ['tr']);
    BlogFixtures::draft('a-draft', 'en');

    expect(latestPosts([]))->toBe('')
        ->and(latestPosts([], 'tr'))->toContain('Post only-turkish tr');
});

it('renders inside a real page of blocks', function () {
    BlogFixtures::post('on-home');
    SiteFixtures::everywhere(PageKind::Standard, 'landing', [['type' => 'latest_posts', 'data' => ['title' => 'News Strip', 'count' => 2]]]);

    $this->get('/en/landing/')->assertOk()->assertSee('News Strip')->assertSee('Post on-home en');
});
