<?php

use App\Site\Blog\Feed\FeedController;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Site\Blog\BlogFixtures;

/** Besleme denetleyicisini doğrudan çağırır (rota `routes/site.php` sahibindedir). */
function feedResponse(string $locale, string $blogPath = 'blog', array $headers = []): Response
{
    $request = Request::create("/{$locale}/{$blogPath}/feed.xml", 'GET', server: $headers);

    return app()->call(new FeedController, ['request' => $request, 'siteLocale' => $locale, 'blogPath' => $blogPath]);
}

beforeEach(function () {
    BlogFixtures::index();
    $this->author = BlogFixtures::author('Jane Doe');
    BlogFixtures::post('feed-one', now()->subDays(2), null, $this->author, blocks: BlogFixtures::body('<p>Hello <strong>world</strong></p>'));
    BlogFixtures::post('feed-two', now()->subDay());
});

it('builds a well-formed RSS 2.0 document with items, atom self link and RFC 822 dates', function () {
    $response = feedResponse('en');
    $xml = new DOMDocument;

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('application/rss+xml')
        ->and($xml->loadXML($response->getContent()))->toBeTrue();

    $xpath = new DOMXPath($xml);
    $xpath->registerNamespace('atom', 'http://www.w3.org/2005/Atom');

    expect($xml->documentElement->getAttribute('version'))->toBe('2.0')
        ->and($xpath->query('//channel/item'))->toHaveCount(2)
        ->and($xpath->query('//channel/atom:link[@rel="self"]')->item(0)->getAttribute('href'))->toEndWith('/en/blog/feed.xml')
        ->and($xpath->query('//channel/item[1]/title')->item(0)->textContent)->toBe('Post feed-two en')
        ->and($xpath->query('//channel/item[1]/link')->item(0)->textContent)->toEndWith('/en/blog/feed-two/')
        ->and($xpath->query('//channel/item[1]/pubDate')->item(0)->textContent)->toMatch('/^[A-Z][a-z]{2}, \d{2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} [+-]\d{4}$/')
        ->and($xpath->query('//channel/item[1]/guid')->item(0)->getAttribute('isPermaLink'))->toBe('true');
});

it('answers 304 to a matching conditional request and 404 for a locale or path without a blog page', function () {
    $etag = feedResponse('en')->headers->get('ETag');

    expect(feedResponse('en', headers: ['HTTP_IF_NONE_MATCH' => $etag])->getStatusCode())->toBe(304);

    expect(fn () => feedResponse('en', 'nope'))->toThrow(NotFoundHttpException::class);
});

it('serves the feed over http for the main language without prefix and for other languages with prefix', function () {
    foreach (['/blog/feed.xml' => 'tr', '/en/blog/feed.xml' => 'en', '/de/blog/feed.xml' => 'de'] as $url => $locale) {
        $response = $this->get($url)->assertOk();

        expect((string) $response->headers->get('Content-Type'))->toContain('application/rss+xml')
            ->and($response->headers->get('Content-Language'))->toBe($locale)
            ->and($response->getContent())->toContain("<language>{$locale}</language>")->toContain("Post feed-two {$locale}");
    }

    $this->get('/tr/blog/feed.xml')->assertNotFound();
    $this->get('/en/nope/feed.xml')->assertNotFound();
});

it('puts the full text into content:encoded only when the site setting asks for the full feed', function () {
    $settings = app(SiteSettings::class);
    $settings->feed_full_content = false;
    $settings->save();

    $summary = $this->get('/en/blog/feed.xml')->getContent();

    $settings->feed_full_content = true;
    $settings->save();

    $full = $this->get('/en/blog/feed.xml')->getContent();

    // `content:encoded` HTML taşır (okuyucular alanı HTML yorumlar): blok içeriği düz metne ezilmez.
    $xml = new DOMDocument;
    $xml->loadXML($full);
    $encoded = implode('', array_map(
        fn (DOMNode $node): string => $node->textContent,
        iterator_to_array($xml->getElementsByTagNameNS('http://purl.org/rss/1.0/modules/content/', 'encoded')),
    ));

    expect($summary)->not->toContain('content:encoded')
        ->and($encoded)->toContain('<strong>world</strong>');
});

it('keeps drafts out of the feed', function () {
    BlogFixtures::draft('feed-draft', 'en');

    expect($this->get('/en/blog/feed.xml')->getContent())->not->toContain('feed-draft');
});
