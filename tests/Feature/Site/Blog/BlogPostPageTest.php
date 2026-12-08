<?php

use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\User;
use App\Site\Preview\PreviewLinks;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Yazı sayfası: başlık bloğu, kapak, gövde + içindekiler (sunucuda başlık kimlikleri), etiketler, paylaşım, komşu ve ilgili
| yazılar, yazar kutusu, BlogPosting yapısal verisi, OG makale alanları; sızıntı, 404/410 ve önizleme.
*/

beforeEach(function () {
    BlogFixtures::index();
});

/** Üç başlıklı örnek gövde. */
function longBody(): array
{
    return BlogFixtures::body('<h2>First Section</h2><p>One.</p><h2>Second Section</h2><p>Two.</p><h3>Detail</h3><p>Three.</p>');
}

it('renders the heading block, body, toc with server-side heading ids and exactly one h1', function () {
    $author = BlogFixtures::author('Jane Doe');
    $category = BlogFixtures::category('News');
    $tag = BlogFixtures::tag('Laravel');
    BlogFixtures::post('hello', now()->subDays(2), $category, $author, [$tag], blocks: longBody());

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();
    $xpath = BlogFixtures::xpath($html);

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($xpath->query('//h1')->item(0)->textContent)->toBe('Post hello en')
        ->and($html)->toContain('News')
        ->and($html)->toContain('Jane Doe')
        ->and($html)->toContain('<h2 id="first-section">First Section</h2>')
        ->and($xpath->query('//nav[contains(@class,"ui-toc")]//a/@href')->length)->toBe(3)
        ->and($xpath->query('//nav[contains(@class,"ui-toc")]//a/@href')->item(0)->nodeValue)->toBe('#first-section')
        ->and($xpath->query('//nav[contains(@class,"ui-breadcrumb")]//a[contains(@href,"/en/blog/category/news/")]')->length)->toBe(1)
        ->and($xpath->query('//ul[contains(@class,"ui-tag-list")]//a[@href="/en/blog/tag/laravel/"]')->length)->toBe(1);
});

it('prints no table of contents for a short body', function () {
    BlogFixtures::post('short', blocks: BlogFixtures::body('<h2>Only</h2><p>x</p>'));

    $html = $this->get('/en/blog/short/')->assertOk()->getContent();

    expect($html)->not->toContain('ui-toc');
});

it('shows the cover once with its measures and without repeating it inside the body', function () {
    $media = BlogFixtures::image('cover-shot.png', 64, 36);
    BlogFixtures::post('with-cover', blocks: [
        ['type' => 'image', 'data' => ['media' => $media->getKey(), 'alt' => 'Cover alt']],
        ...BlogFixtures::body('<p>Body</p>'),
    ]);

    $html = $this->get('/en/blog/with-cover/')->assertOk()->getContent();
    $xpath = BlogFixtures::xpath($html);
    $cover = $xpath->query('//figure[contains(@class,"ui-cover")]/img');

    expect($cover)->toHaveCount(1)
        ->and($cover->item(0)->getAttribute('width'))->toBe('64')
        ->and($cover->item(0)->getAttribute('height'))->toBe('36')
        ->and($cover->item(0)->getAttribute('fetchpriority'))->toBe('high')
        // Dosya adı korunur; aynı adlı dosya diskte varsa yükleyici sıra eki ekler (`cover-shot-2.png`), bu yüzden gövde eşleşir.
        ->and(substr_count($html, '/storage/genel/cover-shot'))->toBeGreaterThanOrEqual(1)
        ->and($xpath->query('//div[contains(@class,"blog-post-body")]//img'))->toHaveCount(0);
});

it('describes the post as BlogPosting from panel and content data', function () {
    $author = BlogFixtures::author('Jane Doe');
    $category = BlogFixtures::category('News');
    $tag = BlogFixtures::tag('Laravel');
    $post = BlogFixtures::post('hello', now()->subDays(2), $category, $author, [$tag], blocks: longBody());

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();
    $graph = BlogFixtures::graph($html);
    $article = $graph['BlogPosting'];

    expect($article['headline'])->toBe('Post hello en')
        ->and($article['@id'])->toBe(SiteFixtures::url('/en/blog/hello/').'#article')
        ->and($article['url'])->toBe(SiteFixtures::url('/en/blog/hello/'))
        ->and($article['inLanguage'])->toBe('en')
        ->and($article['articleSection'])->toBe('News')
        ->and($article['keywords'])->toBe('Laravel')
        ->and($article['author'])->toBe(['@type' => 'Person', 'name' => 'Jane Doe', 'url' => SiteFixtures::url('/en/blog/author/jane-doe/')])
        ->and($article['datePublished'])->toBe($post->translationFor('en')->published_at->toIso8601String())
        ->and($article['wordCount'])->toBeGreaterThan(0)
        ->and($article['mainEntityOfPage'])->toBe(['@id' => SiteFixtures::url('/en/blog/hello/').'#webpage'])
        ->and(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Blog en', 'News', 'Post hello en']);
});

it('falls back to the publisher organization when the post has no author', function () {
    BlogFixtures::post('anonymous');

    $article = BlogFixtures::graph($this->get('/en/blog/anonymous/')->getContent())['BlogPosting'];

    expect($article['author']['@type'])->toBe('Organization');
});

it('emits Open Graph article fields, the article type, canonical, hreflang and the RSS link', function () {
    $category = BlogFixtures::category('News');
    $tag = BlogFixtures::tag('Laravel');
    BlogFixtures::post('hello', now()->subDays(2), $category, null, [$tag]);

    $this->get('/en/blog/hello/?page=3')->assertNotFound();

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta property="article:published_time"')->toContain('<meta property="article:modified_time"')
        ->toContain('<meta property="article:section" content="News">')->toContain('<meta property="article:tag" content="Laravel">')
        ->toContain('type="application/rss+xml"')
        ->and(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/en/blog/hello/'))
        ->and(SiteFixtures::hreflangs($html))->toHaveKeys(['tr', 'en', 'de', 'fr', 'nl']);
});

it('lets the panel override the open graph type of the post', function () {
    $post = BlogFixtures::post('hello');
    $post->seo()->create(['locale' => 'en', 'og_type' => 'website']);

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:type" content="website">')->not->toContain('article:published_time');
});

it('links the previous and the next post and the related posts by category and tag', function () {
    $category = BlogFixtures::category('News');
    $tag = BlogFixtures::tag('Laravel');
    BlogFixtures::post('p1', now()->subDays(4), $category);
    BlogFixtures::post('p2', now()->subDays(3), $category, tags: [$tag]);
    BlogFixtures::post('p3', now()->subDays(2), $category, tags: [$tag]);
    BlogFixtures::post('unrelated', now()->subDay());
    BlogFixtures::post('p5', now()->subHours(5));

    $html = $this->get('/en/blog/p3/')->assertOk()->getContent();
    $xpath = BlogFixtures::xpath($html);
    $related = array_map(fn ($node) => $node->nodeValue, iterator_to_array($xpath->query('//section[@aria-labelledby="blog-related-title"]//a/@href')));

    expect($xpath->query('//a[@rel="prev"]/@href')->item(0)->nodeValue)->toBe('/en/blog/p2/')
        ->and($xpath->query('//a[@rel="next"]/@href')->item(0)->nodeValue)->toBe('/en/blog/unrelated/')
        ->and($related)->toBe(['/en/blog/p2/', '/en/blog/p1/'])
        ->and($related)->not->toContain('/en/blog/p3/');
});

it('boxes the author and links to the author page', function () {
    $author = BlogFixtures::author('Jane Doe');
    BlogFixtures::post('hello', author: $author);

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();
    $box = BlogFixtures::xpath($html)->query('//aside[contains(@class,"blog-author")]');

    expect($box)->toHaveCount(1)
        ->and($box->item(0)->textContent)->toContain('Jane Doe')->toContain('Editor')->toContain('Writes about software.')
        ->and(BlogFixtures::xpath($html)->query('//aside[contains(@class,"blog-author")]//a[@href="/en/blog/author/jane-doe/"]')->length)->toBeGreaterThan(0);
});

it('offers share links as plain anchors without any third-party script', function () {
    BlogFixtures::post('hello');

    $html = $this->get('/en/blog/hello/')->assertOk()->getContent();
    $links = array_map(fn ($node) => $node->nodeValue, iterator_to_array(BlogFixtures::xpath($html)->query('//nav[contains(@class,"blog-share")]//a/@href')));
    $scripts = array_map(fn ($node) => $node->nodeValue, iterator_to_array(BlogFixtures::xpath($html)->query('//script/@src')));

    expect($links)->toHaveCount(4)
        ->and($links[0])->toContain('linkedin.com')->toContain(rawurlencode(SiteFixtures::url('/en/blog/hello/')))
        ->and($links[3])->toStartWith('mailto:?subject=')
        ->and($html)->not->toContain('platform.twitter.com')->not->toContain('connect.facebook.net')
        ->and(array_filter($scripts, fn ($src) => ! str_contains($src, '/build/') && ! str_starts_with($src, '/')))->toBe([]);
});

it('answers 404 for a post without a published translation in the language and still serves other languages', function () {
    BlogFixtures::post('only-turkish', locales: ['tr']);

    $this->get('/blog/only-turkish/')->assertOk();
    $this->get('/en/blog/only-turkish/')->assertNotFound();
});

it('answers 404 or 410 for a deleted post and never serves a trashed one', function () {
    $post = BlogFixtures::post('doomed');
    $post->delete();

    expect($this->get('/en/blog/doomed/')->getStatusCode())->toBeIn([404, 410]);
});

it('keeps the language switcher on the post for translated languages only', function () {
    BlogFixtures::post('two-langs', locales: ['tr', 'en']);

    $html = $this->get('/en/blog/two-langs/')->assertOk()->getContent();
    $alternates = SiteFixtures::hreflangs($html);

    expect(array_keys($alternates))->toEqualCanonicalizing(['tr', 'en', 'x-default'])
        ->and($alternates['tr'])->toBe(SiteFixtures::url('/blog/two-langs/'));
});

it('shows a draft to a signed-in editor through the signed preview, without indexing', function () {
    $draft = BlogFixtures::draft('secret', 'en');
    $editor = User::factory()->editor()->create(['is_active' => true]);

    $response = $this->actingAs($editor)->get(app(PreviewLinks::class)->url($draft, 'en'))->assertOk();

    expect($response->getContent())->toContain('Draft secret')->toContain('noindex')
        ->and((string) $response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $this->get('/en/blog/secret/')->assertNotFound();
});

it('derives the reading time and the date meta from the content row', function () {
    BlogFixtures::post('timed', now()->subDays(3));
    PostTranslation::query()->where('slug', 'timed')->where('locale', 'en')->update(['reading_minutes' => 7]);

    $html = $this->get('/en/blog/timed/')->assertOk()->getContent();

    expect($html)->toContain('7 min read')->toContain('<time datetime="');
    expect(Post::query()->count())->toBe(1);
});

it('sizes the related grid by the number of cards and prints a collapsible table of contents', function () {
    $category = BlogFixtures::category('News');
    BlogFixtures::post('main', now()->subDay(), $category, blocks: longBody());
    BlogFixtures::post('sibling', now()->subDays(2), $category);

    $html = $this->get('/en/blog/main/')->assertOk()->getContent();

    expect($html)->toContain('<ul class="blog-related-grid" data-count="1">')
        // Sunucu çıktısında kapalı basılır; geniş görünümde açık çizim stil katmanındadır (R2-312).
        ->and(preg_match('/<details class="ui-toc-inner">/', $html))->toBe(1);
});
