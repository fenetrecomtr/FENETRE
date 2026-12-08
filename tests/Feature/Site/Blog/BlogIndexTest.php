<?php

use App\Models\Cms\PostTranslation;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Blog dizini: sayfa başlığı, kategori çipleri, öne çıkan yazı + akış, sayfalama, sızıntı denetimi (taslak/zamanlanmış),
| SEO (kanonik, hreflang, robots), RSS bağlantısı ve 5 dil.
*/

beforeEach(function () {
    $this->index = BlogFixtures::index();
});

it('renders the index in the main language without prefix and in other languages with prefix', function (string $locale, string $url) {
    BlogFixtures::post('first-post', now()->subDay());

    $html = $this->get($url)->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain("Post first-post {$locale}")
        ->and($html)->toContain('lang="'.$locale.'"');
})->with([
    'tr (main, no prefix)' => ['tr', '/blog/'],
    'en' => ['en', '/en/blog/'],
    'de' => ['de', '/de/blog/'],
    'fr' => ['fr', '/fr/blog/'],
    'nl' => ['nl', '/nl/blog/'],
]);

it('shows the featured post first and lists the others without repeating it', function () {
    BlogFixtures::post('older', now()->subDays(3));
    BlogFixtures::post('star', now()->subDays(2), featured: true);
    BlogFixtures::post('newest', now()->subDay());

    $html = $this->get('/en/blog/')->assertOk()->getContent();
    $featured = BlogFixtures::xpath($html)->query('//article[contains(@class,"ui-blog-feed-featured")]//a');
    $entries = BlogFixtures::xpath($html)->query('//article[contains(@class,"ui-blog-feed-entry")]//a');

    expect($featured)->toHaveCount(1)
        ->and($featured->item(0)->getAttribute('href'))->toBe('/en/blog/star/')
        ->and($entries)->toHaveCount(2)
        ->and($entries->item(0)->getAttribute('href'))->toBe('/en/blog/newest/')
        ->and($entries->item(1)->getAttribute('href'))->toBe('/en/blog/older/');
});

it('lists category chips with post counts and marks "all" as current on the index', function () {
    $news = BlogFixtures::category('News');
    $guides = BlogFixtures::category('Guides');
    BlogFixtures::post('a', category: $news);
    BlogFixtures::post('b', category: $news);
    BlogFixtures::post('c', category: $guides);

    $html = $this->get('/en/blog/')->assertOk()->getContent();
    $chips = BlogFixtures::xpath($html)->query('//nav[contains(@class,"ui-chip-group")]//a');

    expect($chips)->toHaveCount(3)
        ->and($chips->item(0)->getAttribute('href'))->toBe('/en/blog/')
        ->and($chips->item(0)->getAttribute('aria-current'))->toBe('true')
        ->and(trim(preg_replace('/\s+/', ' ', $chips->item(1)->textContent)))->toBe('News 2')
        ->and(trim(preg_replace('/\s+/', ' ', $chips->item(2)->textContent)))->toBe('Guides 1');
});

it('paginates with ?page=N, keeps page one free of a query and canonicalizes later pages with the page number', function () {
    BlogFixtures::perPage(2);

    foreach (range(1, 5) as $n) {
        BlogFixtures::post("post-{$n}", now()->subDays($n));
    }

    $first = $this->get('/en/blog/')->assertOk()->getContent();
    $second = $this->get('/en/blog/?page=2')->assertOk()->getContent();
    $links = BlogFixtures::xpath($first)->query('//nav[contains(@class,"ui-pagination")]//a/@href');
    $hrefs = array_map(fn ($node) => $node->nodeValue, iterator_to_array($links));

    expect($hrefs)->toContain('/en/blog/?page=2')->toContain('/en/blog/?page=3')
        ->not->toContain('/en/blog/?page=1')
        ->and(SiteFixtures::canonical($first))->toBe(SiteFixtures::url('/en/blog/'))
        ->and(SiteFixtures::canonical($second))->toBe(SiteFixtures::url('/en/blog/?page=2'))
        ->and($second)->toContain('Post post-3 en')->not->toContain('Post post-1 en')
        ->and($second)->not->toContain('rel="next" href="')
        ->and($this->get('/en/blog/?page=1')->getContent())->toContain('Post post-1 en');

    $this->get('/en/blog/?page=4')->assertNotFound();
});

it('shows an empty state with status 200 while there are no published posts', function () {
    $html = $this->get('/en/blog/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain('No Posts Yet')
        ->and($html)->not->toContain('ui-blog-feed-featured');
});

it('never leaks drafts, scheduled posts or posts of other languages into the index and the feed', function () {
    BlogFixtures::post('live');
    BlogFixtures::draft('hidden-draft', 'en');
    BlogFixtures::scheduled('hidden-scheduled', 'en');
    BlogFixtures::post('only-turkish', locales: ['tr']);

    $html = $this->get('/en/blog/')->assertOk()->getContent();
    $feed = $this->get('/en/blog/feed.xml')->assertOk()->getContent();

    expect($html)->toContain('Post live en')
        ->not->toContain('hidden-draft')->not->toContain('hidden-scheduled')->not->toContain('only-turkish')
        ->and($feed)->toContain('Post live en')->not->toContain('hidden-draft')->not->toContain('hidden-scheduled')->not->toContain('only-turkish');

    $this->get('/en/blog/hidden-draft/')->assertNotFound();
    $this->get('/en/blog/hidden-scheduled/')->assertNotFound();
});

it('emits the page head from panel data: canonical, hreflang set, robots, and the RSS alternate link', function () {
    BlogFixtures::post('first-post');

    $html = $this->get('/en/blog/')->assertOk()->getContent();
    $alternates = SiteFixtures::hreflangs($html);

    expect(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/en/blog/'))
        ->and($alternates['tr'])->toBe(SiteFixtures::url('/blog/'))
        ->and($alternates['de'])->toBe(SiteFixtures::url('/de/blog/'))
        ->and($html)->toContain('<link rel="alternate" type="application/rss+xml" title="Blog en - ')
        ->and($html)->toContain('href="'.SiteFixtures::url('/en/blog/feed.xml').'"')
        ->and($html)->not->toContain('noindex');
});

it('describes the listing for machines: CollectionPage with an ItemList of absolute post addresses', function () {
    BlogFixtures::post('first-post', now()->subDay());
    BlogFixtures::post('second-post', now()->subDays(2));

    $graph = BlogFixtures::graph($this->get('/en/blog/')->getContent());

    expect($graph)->toHaveKeys(['CollectionPage', 'ItemList', 'BreadcrumbList'])
        ->and(array_column($graph['ItemList']['itemListElement'], 'url'))->toBe([
            SiteFixtures::url('/en/blog/first-post/'),
            SiteFixtures::url('/en/blog/second-post/'),
        ]);
});

it('makes the markdown twin of the index available', function () {
    BlogFixtures::post('first-post');

    $this->get('/en/blog.md')->assertOk();
});

it('refreshes the cached index as soon as a post is published', function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();

    BlogFixtures::post('first-post', now()->subDay());

    expect($this->get('/en/blog/')->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($this->get('/en/blog/')->headers->get('X-Page-Cache'))->toBe('hit');

    BlogFixtures::post('brand-new', now()->subMinute());

    $response = $this->get('/en/blog/');

    expect($response->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($response->getContent())->toContain('Post brand-new en');

    PostTranslation::query()->where('slug', 'brand-new')->where('locale', 'en')->update(['title' => 'Renamed']);
    PostTranslation::query()->where('slug', 'brand-new')->where('locale', 'en')->first()->touch();

    expect($this->get('/en/blog/')->headers->get('X-Page-Cache'))->toBe('miss');
});
