<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Site\Blocks\BlockWindowWatcher;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Search\SearchFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Zamanlanmış bloklar: sayfa önbelleği açıkken pencere sınırında içerik zamanında açılır ve kapanır; pencere dışı blok
| HTML dışındaki çıktılara da (Markdown ikizi, arama, besleme, yapısal veri, giriş kararı) sızmaz.
*/

beforeEach(function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
    $this->travelTo(now()->startOfMinute());
});

/** Verilen pencereli metin bloğu. */
function windowedText(string $text, ?string $from = null, ?string $until = null): array
{
    return ['type' => 'rich_text', 'data' => array_filter(['body' => "<p>{$text}</p>", 'visible_from' => $from, 'visible_until' => $until])];
}

it('shows and hides a scheduled block on time although the page is cached', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [
        windowedText('Always'),
        windowedText('Opening-soon', from: now()->addMinutes(2)->toDateTimeString()),
        windowedText('Closing-soon', until: now()->addMinutes(4)->toDateTimeString()),
    ]);

    $first = $this->get('/about/')->assertOk();

    expect($first->getContent())->toContain('Closing-soon')->not->toContain('Opening-soon')
        ->and((int) $first->headers->getCacheControlDirective('max-age'))->toBeLessThanOrEqual(120)
        ->and($this->get('/about/')->headers->get('X-Page-Cache'))->toBe('hit');

    $this->travel(121)->seconds();

    expect($this->get('/about/')->getContent())->toContain('Opening-soon')->toContain('Closing-soon');

    $this->travel(3)->minutes();

    expect($this->get('/about/')->getContent())->toContain('Opening-soon')->not->toContain('Closing-soon');
});

it('bumps the content epoch only when a window boundary has passed', function () {
    SiteFixtures::everywhere(PageKind::About, 'about', [windowedText('Later', from: now()->addMinutes(5)->toDateTimeString())]);
    $watcher = app(BlockWindowWatcher::class);

    $watcher->sync();
    $before = SeoEpoch::current();

    expect($watcher->sync())->toBe(0)->and(SeoEpoch::current())->toBe($before);

    $this->travel(6)->minutes();

    expect($watcher->sync())->toBe(count(config('locales.supported')))
        ->and(SeoEpoch::current())->not->toBe($before)
        ->and($watcher->sync())->toBe(0);
});

it('keeps blocks outside their window out of the markdown twin, search, feed and structured data', function () {
    SearchFixtures::searchPage();
    BlogFixtures::index();
    $group = FaqGroup::factory()->create();
    FaqItem::query()->create(['group_id' => $group->getKey(), 'question' => ['en' => 'Secretquestion?'], 'answer' => ['en' => 'Secretanswer'], 'is_active' => true]);
    $future = now()->addWeek()->toDateTimeString();
    $past = now()->subWeek()->toDateTimeString();
    $hidden = [
        windowedText('Futureword', from: $future),
        windowedText('Expiredword', until: $past),
        ['type' => 'faq', 'data' => ['group_id' => $group->getKey(), 'visible_from' => $future]],
    ];
    SiteFixtures::everywhere(PageKind::About, 'about', [windowedText('Openword'), ...$hidden]);
    BlogFixtures::post('windowed', now()->subDay(), blocks: [windowedText('Openword'), ...$hidden]);
    tap(app(SiteSettings::class), fn (SiteSettings $settings) => $settings->fill(['feed_full_content' => true]))->save();
    SearchFixtures::index();

    $outputs = [
        $this->get('/en/about/')->assertOk()->getContent(),
        $this->get('/en/about.md')->assertOk()->getContent(),
        $this->get('/en/blog/windowed/')->assertOk()->getContent(),
        $this->get('/en/blog/feed.xml')->assertOk()->getContent(),
    ];

    foreach ($outputs as $output) {
        expect($output)->toContain('Openword')->not->toContain('Futureword')->not->toContain('Expiredword')->not->toContain('Secretquestion');
    }

    expect($this->getJson('/en/search/suggest/?q=futureword')->json('hits'))->toBe([])
        ->and($this->getJson('/en/search/suggest/?q=expiredword')->json('hits'))->toBe([])
        ->and($this->getJson('/en/search/suggest/?q=openword')->json('hits'))->not->toBe([]);
});

it('keeps the contact form and a single H1 when the first blocks are outside their window', function () {
    $future = now()->addWeek()->toDateTimeString();
    SiteFixtures::everywhere(PageKind::Contact, 'contact', [
        ['type' => 'hero', 'data' => ['title' => 'Hidden hero', 'visible_from' => $future]],
        ['type' => 'contact_form', 'data' => ['form_key' => 'contact', 'consent_version' => 'v1', 'visible_from' => $future]],
    ]);

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->not->toContain('Hidden hero')
        ->and(substr_count($html, 'data-site-form'))->toBe(1);
});

it('answers 404 for a page number on a page without pagination and caches no extra entry', function (string $url) {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get($url)->assertNotFound();

    expect($this->get($url)->headers->get('X-Page-Cache'))->not->toBe('hit');
})->with(['/about/?page=2', '/about/?page=1', '/about/?page=abc', '/en/about.md?page=2']);

it('caches only real page numbers of a paginated list', function () {
    BlogFixtures::index();
    $settings = app(SiteSettings::class);
    $settings->posts_per_page = 1;
    $settings->save();
    BlogFixtures::post('one', now()->subDay());
    BlogFixtures::post('two', now()->subDays(2));

    // Gerçek ikinci sayfa ilk istekte yazılır, ikincide önbellekten gelir.
    expect($this->get('/blog/?page=2')->assertOk()->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($this->get('/blog/?page=2')->headers->get('X-Page-Cache'))->toBe('hit');

    foreach (['/blog/?page=1', '/blog/?page=abc'] as $url) {
        $this->get($url)->assertOk();
        expect($this->get($url)->headers->get('X-Page-Cache'))->not->toBe('hit', $url);
    }

    expect(SiteFixtures::canonical($this->get('/blog/?page=1')->getContent()))->toBe(SiteFixtures::url('/blog/'));

    foreach (['/blog/?page=0', '/blog/?page=99', '/blog/?page=9999999999'] as $url) {
        $this->get($url)->assertNotFound();
        expect($this->get($url)->headers->get('X-Page-Cache'))->not->toBe('hit', $url);
    }
});

it('links the visible breadcrumbs relatively and keeps structured data absolute', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::everywhere(PageKind::About, 'about');

    $html = $this->get('/en/about/')->assertOk()->getContent();
    preg_match_all('#<a\s[^>]*ui-breadcrumb-link[^>]*>#', $html, $all);

    expect($all[0])->not->toBeEmpty();

    foreach ($all[0] as $anchor) {
        expect($anchor)->toMatch('#href="/(?!/)#');
    }

    expect($html)->toMatch('#"item":\s*"'.preg_quote(SiteFixtures::url('/en/'), '#').'"#');
});
