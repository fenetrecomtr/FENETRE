<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Publishing\PublishingService;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Sitemap\SitemapBuilder;
use App\Site\Seo\Sitemap\SitemapSource;
use App\Support\Cms\SeedArtScenes;
use App\Support\Cms\SeedArtShapes;
use App\Support\Cms\SeedCompareRows;
use App\Support\Cms\SeedPlaceholderArt;
use App\Support\DesignSystem\TokenCatalog;
use Database\Seeders\CmsSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Tohum içeriği ve yenilemesi: açık ve birbirinden farklı çizimler, yapılandırılmış yasal taslaklar, boş karşılaştırma
| tablosunun dizine kapanması ve modül satırlarıyla dolması, dokunulmamış eski içeriğin yenilenmesi.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** @return array<string, string> Marka ikonu dışındaki tüm tohum çizimleri. */
function lightSeedArt(): array
{
    $art = ['logo' => SeedArtScenes::logoMark(), 'share' => SeedArtScenes::shareImage()];

    foreach (SeedPlaceholderArt::SCREENS as $screen) {
        $art['screen-'.$screen] = SeedPlaceholderArt::screen($screen);
    }

    foreach (range(0, SeedArtScenes::COVERS - 1) as $index) {
        $art['cover-'.$index] = SeedArtScenes::cover($index);
    }

    foreach (SeedArtScenes::ILLUSTRATIONS as $key) {
        $art['illustration-'.$key] = SeedArtScenes::illustration($key);
    }

    return $art;
}

/** Tohum çevirisini verilen blokla yeniden yayımlar. */
function republishSeedPage(PageKind $kind, string $locale, array $blocks): PageTranslation
{
    $page = Page::query()->where('key', $kind->value)->firstOrFail();
    $translation = $page->translations()->where('locale', $locale)->firstOrFail();
    $translation->blocks = $blocks;
    $translation->save();
    app(PublishingService::class)->publish($page, $locale);

    return $translation->refresh();
}

it('draws every seed scene on a light background, without dark status colors and without repeats', function () {
    $tokens = new TokenCatalog;
    $dark = array_map(fn (string $token): string => $tokens->color($token), ['color-success', 'color-warning', 'color-info']);
    $art = lightSeedArt();

    foreach ($art as $name => $svg) {
        preg_match('#<rect width="\d+" height="\d+" fill="\#([0-9a-fA-F]{6})"#', $svg, $background);
        [$red, $green, $blue] = array_map(hexdec(...), str_split($background[1], 2));

        expect((0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255)->toBeGreaterThan(0.85, $name);

        foreach ($dark as $color) {
            expect($svg)->not->toContain($color, $name);
        }
    }

    expect(array_unique($art))->toHaveCount(count($art))
        ->and((new ReflectionClass(SeedArtShapes::class))->getConstants())->not->toHaveKeys(['SUCCESS', 'WARNING', 'INFO']);
});

it('seeds structured legal drafts in every language', function () {
    $this->seed(CmsSiteSeeder::class);

    foreach ([PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk] as $kind) {
        foreach (Page::query()->where('key', $kind->value)->firstOrFail()->translations as $translation) {
            $body = (string) $translation->blocks[0]['data']['body'];

            expect(substr_count($body, '<h2>'))->toBeGreaterThanOrEqual(4, "{$kind->value} {$translation->locale}")
                ->and($body)->toStartWith('<p><em>')
                ->and($body)->not->toContain('cookie preferences link');
        }
    }
});

it('refreshes untouched old legal pages and pricing heading, and keeps edited ones', function () {
    $this->seed(CmsSiteSeeder::class);

    $old = '<p>This site stores only what it needs to work. Optional categories stay off unless you allow them.</p><p>You can change your choice at any time using the cookie preferences link at the bottom of the page.</p>';
    $untouched = republishSeedPage(PageKind::Cookies, 'en', [['type' => 'rich_text', 'data' => ['body' => $old, 'spacing' => 'md', 'background' => 'default']]]);
    $edited = republishSeedPage(PageKind::Privacy, 'en', [['type' => 'rich_text', 'data' => ['body' => '<p>Our own text.</p>']]]);
    $pricing = republishSeedPage(PageKind::Pricing, 'en', [['type' => 'pricing_table', 'data' => ['title' => 'Simple, transparent pricing']]]);

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();

    expect($untouched->refresh()->blocks[0]['data']['body'])->toBe(trans('site_defaults.legal.cookies', [], 'en'))
        ->and($edited->refresh()->blocks[0]['data']['body'])->toBe('<p>Our own text.</p>')
        ->and($pricing->refresh()->blocks[0]['data']['title'])->toBe('Simple, Transparent Pricing');

    $this->artisan('site:seed-refresh', ['--apply' => true])
        ->expectsOutputToContain(__('cms_seed_catalog.refresh.nothing'))
        ->assertSuccessful();
});

it('refreshes an untouched French legal draft that was written without non-breaking spaces', function () {
    $this->seed(CmsSiteSeeder::class);

    $current = (string) trans('site_defaults.legal.cookies', [], 'fr');
    $unspaced = str_replace("\u{00A0}", ' ', $current);
    $stale = republishSeedPage(PageKind::Cookies, 'fr', [['type' => 'rich_text', 'data' => ['body' => $unspaced, 'spacing' => 'md', 'background' => 'default']]]);

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();

    expect($unspaced)->not->toBe($current)
        ->and($stale->refresh()->blocks[0]['data']['body'])->toBe($current);
});

it('opens the about page with its page heading and a natural translation sentence', function () {
    $this->seed(CmsSiteSeeder::class);

    $blocks = Page::query()->where('key', PageKind::About->value)->firstOrFail()->translationFor('tr')->blocks;

    expect(array_column($blocks, 'type'))->not->toContain('hero')
        ->and($blocks[0]['data']['body'])->not->toContain('ana dili o olan');

    $path = app(SiteUrlGenerator::class)->path(Page::query()->where('key', PageKind::About->value)->firstOrFail(), 'tr');
    $html = $this->get($path)->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toMatch('#class="ui-page-header[^"]*" data-variant="default"#');
});

describe('plan comparison', function () {
    beforeEach(function () {
        $this->stock = PricingFixtures::module('stock', 'Stock');
        PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '10.00']], [$this->stock]);
        $this->compare = SiteFixtures::everywhere(PageKind::Compare, 'compare');
    });

    $listed = fn (): bool => collect(app(SitemapBuilder::class)->entries('tr', SitemapSource::Page))
        ->contains(fn ($entry): bool => str_ends_with($entry->loc, '/compare/'));

    it('keeps an empty comparison out of the index and the sitemap', function () use ($listed) {
        $html = $this->get('/compare/')->assertOk()->getContent();

        expect($html)->toMatch('#<meta name="robots" content="noindex#')
            ->and($listed())->toBeFalse();
    });

    it('fills the matrix from module relations in five languages and indexes the page', function (string $locale) use ($listed) {
        expect(app(SeedCompareRows::class)->fill(true))->toBe(['stock']);

        $html = $this->get(($locale === config('locales.default') ? '' : '/'.$locale).'/compare/')->assertOk()->getContent();

        expect($html)->toContain('data-section="pricing-compare"')
            ->toContain(trans('cms_seed_catalog.matrix.group', [], $locale))
            ->not->toContain('content="noindex')
            ->and($listed())->toBeTrue();
    })->with(['tr', 'en', 'de', 'fr', 'nl']);

    it('writes the tax sentence once on the pricing page that also draws the matrix', function (string $locale) {
        app(SeedCompareRows::class)->fill(true);
        SiteFixtures::everywhere(PageKind::Pricing, 'pricing');

        $html = $this->get(($locale === config('locales.default') ? '' : '/'.$locale).'/pricing/')->assertOk()->getContent();

        expect($html)->toContain('data-section="pricing-compare"')
            ->and(substr_count($html, e(trans('site_catalog.tax_note', [], $locale))))->toBe(1);
    })->with(['tr', 'en', 'de', 'fr', 'nl']);

    it('never touches rows that already exist', function () {
        $row = FeatureRow::factory()->create();

        expect(app(SeedCompareRows::class)->fill(true))->toBe([])
            ->and(FeatureRow::query()->count())->toBe(1)
            ->and($row->fresh()->updated_at->equalTo($row->updated_at))->toBeTrue();
    });
});
