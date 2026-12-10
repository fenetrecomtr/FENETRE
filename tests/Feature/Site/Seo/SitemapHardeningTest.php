<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Tag;
use App\Site\Seo\Sitemap\SitemapBuilder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\SiteFixtures;

it('answers unknown sitemap parts with 404', function (string $part) {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get("/sitemaps/{$part}.xml")->assertNotFound();
})->with(['unknown source' => 'tr-nope-1', 'page number out of range' => 'tr-page-99', 'unsupported language' => 'zz-page-1', 'zero page' => 'tr-page-0']);

it('serves a repeated part request from the cache without rebuilding the entries', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/sitemaps/tr-page-1.xml')->assertOk();

    // İkinci istekte içerik tablolarına hiç sorgu gitmez: belge ve parça listesi önbellektedir.
    DB::enableQueryLog();
    $this->get('/sitemaps/tr-page-1.xml')->assertOk();
    $contentQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains((string) $query['query'], 'page_translations'));
    DB::disableQueryLog();

    expect($contentQueries)->toHaveCount(0);
});

it('throttles anonymous sitemap part requests', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    foreach (range(1, 60) as $_) {
        $this->get('/sitemaps/tr-page-1.xml')->assertOk();
    }

    $this->get('/sitemaps/tr-page-1.xml')->assertStatus(429);
});

it('checks thin taxonomy pages with a constant number of queries regardless of how many exist', function () {
    SiteFixtures::everywhere(PageKind::BlogIndex, 'blog');
    $measure = function (): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(SitemapBuilder::class)->parts();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    Tag::factory()->create();
    $measure(); // Isınma: ilk ölçüm soğuk önbellek sorgularını da sayar.
    $baseline = $measure();

    Tag::factory()->count(11)->create();

    // Etiket başına sayım sorgusu olsaydı 12 etiketle sorgu sayısı artardı.
    expect($measure())->toBe($baseline);
});
