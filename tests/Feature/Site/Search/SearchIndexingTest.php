<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\SiteSearchDocument;
use App\Models\Plan;
use App\Site\Publishing\PublishingService;
use Tests\Feature\Cms\CmsFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\Search\SearchFixtures;
use Tests\Feature\Site\SiteFixtures;

it('indexes content when it is published and removes it when it is withdrawn', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about'], published: false);

    app(PublishingService::class)->publish($page, 'en');

    expect(SiteSearchDocument::query()->where('locale', 'en')->pluck('url_path')->all())->toBe(['/en/about/'])
        ->and(SiteSearchDocument::query()->where('locale', 'tr')->count())->toBe(0);

    app(PublishingService::class)->unpublish($page, 'en');

    expect(SiteSearchDocument::query()->count())->toBe(0);
});

it('indexes active FAQ items with an anchor on the FAQ page and keeps them in sync with edits', function () {
    SiteFixtures::everywhere(PageKind::Faq, 'faq');
    $group = FaqGroup::factory()->create(['key' => 'billing', 'name' => ['en' => 'Billing']]);
    $item = $group->items()->create([
        'question' => ['en' => 'How do I cancel?', 'tr' => 'Nasıl iptal ederim?'],
        'answer' => ['en' => '<p>Open <strong>Settings</strong> and choose cancel.</p>', 'tr' => '<p>Ayarlar sayfasını açın.</p>'],
        'is_active' => true,
    ]);

    $document = SiteSearchDocument::query()->where('locale', 'en')->where('doc_type', 'faq')->sole();

    expect($document->title)->toBe('How do I cancel?')
        ->and($document->url_path)->toBe('/en/faq/#faq-billing')
        ->and($document->body)->toBe('Open Settings and choose cancel.')
        ->and(SiteSearchDocument::query()->where('locale', 'tr')->where('doc_type', 'faq')->exists())->toBeTrue();

    $item->update(['is_active' => false]);
    expect(SiteSearchDocument::query()->where('doc_type', 'faq')->count())->toBe(0);

    $item->update(['is_active' => true]);
    $group->delete();
    expect(SiteSearchDocument::query()->where('doc_type', 'faq')->count())->toBe(0);
});

it('lists catalog profiles without prices and drops them when the plan is deactivated', function () {
    $plan = Plan::query()->create(['code' => 'pro', 'name' => ['en' => 'Pro'], 'is_active' => true]);
    PricingFixtures::profile($plan, ['en' => 'pro', 'tr' => 'pro'], 'Pro Plan', features: [['title' => 'Unlimited users', 'text' => 'No seat limits', 'icon' => 'users']]);
    PricingFixtures::pricingPage();
    SearchFixtures::index();

    $document = SiteSearchDocument::query()->where('locale', 'en')->where('doc_type', 'catalog')->sole();

    expect($document->title)->toBe('Pro Plan en')
        ->and($document->body)->toContain('Unlimited users')
        ->and($document->search_text)->not->toContain('eur');

    $plan->update(['is_active' => false]);

    expect(SiteSearchDocument::query()->where('doc_type', 'catalog')->count())->toBe(0);
});

it('rebuilds the index idempotently and removes stale rows', function () {
    SearchFixtures::page('en', 'one', 'First Page', 'Alpha.');
    $stale = SiteSearchDocument::query()->create([
        'locale' => 'en', 'doc_type' => 'page', 'source_type' => 'cms_page', 'source_id' => 9999, 'title' => 'Ghost',
        'url_path' => '/en/ghost', 'excerpt' => '', 'body' => 'x', 'search_text' => ' ghost', 'indexed_at' => now(),
    ]);

    expect(SearchFixtures::index())->toBe(1)
        ->and(SearchFixtures::index())->toBe(1)
        ->and(SiteSearchDocument::query()->whereKey($stale->getKey())->exists())->toBeFalse()
        ->and(SiteSearchDocument::query()->count())->toBe(1);

    $this->artisan('site:search-reindex')->assertSuccessful();
});

it('removes a deleted page from the index and restores it with the page', function () {
    $page = SearchFixtures::page('en', 'gone', 'Gone Page', 'Alpha.');
    SearchFixtures::index();
    expect(SiteSearchDocument::query()->where('locale', 'en')->count())->toBe(1);

    $page->delete();
    expect(SiteSearchDocument::query()->count())->toBe(0);

    $page->restore();
    expect(SiteSearchDocument::query()->where('locale', 'en')->pluck('url_path')->all())->toBe(['/en/gone/']);
});
