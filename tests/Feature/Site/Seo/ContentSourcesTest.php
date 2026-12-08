<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Plan;
use App\Settings\SeoSettings;
use App\Support\Seo\Geo\Sources\ContentSourceRegistry;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

it('registers page, post and FAQ sources next to the catalog sources and enables them by default', function () {
    $registry = app(ContentSourceRegistry::class);

    expect($registry->all()->keys()->all())->toContain('pages', 'posts', 'faq', 'plans', 'modules', 'site')
        ->and(app(SeoSettings::class)->llms_include_sections)->toBe(['pages', 'plans', 'modules', 'posts', 'faq', 'site']);
});

it('writes llms.txt sections with links to site pages, posts, FAQ answers and plan profiles', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');
    SiteFixtures::everywhere(PageKind::Faq, 'faq');
    $hidden = SiteFixtures::everywhere(PageKind::Standard, 'hidden');
    $hidden->seo()->create(['locale' => 'tr', 'robots_index' => false]);
    BlogFixtures::index();
    BlogFixtures::post('hello', now()->subDay());
    FaqGroup::factory()->create(['key' => 'general', 'name' => ['tr' => 'Genel']])->items()->create([
        'question' => ['tr' => 'Nasıl başlarım?'], 'answer' => ['tr' => '<p>Kaydolun.</p>'], 'is_active' => true,
    ]);
    $plan = Plan::query()->create(['code' => 'pro', 'name' => ['tr' => 'Pro'], 'description' => ['tr' => 'Büyük ekipler'], 'is_active' => true, 'sort_order' => 1]);
    PricingFixtures::pricingPage();
    PricingFixtures::profile($plan, ['tr' => 'pro'], 'Pro Planı');

    $llms = $this->get('/llms.txt')->assertOk()->getContent();
    $full = $this->get('/llms-full.txt')->assertOk()->getContent();

    expect($llms)->toContain('## Sayfalar')
        ->toContain('['.'About tr'.']('.SiteFixtures::url('/about.md').')')
        ->toContain('## Blog')->toContain('('.SiteFixtures::url('/blog/hello.md').')')
        ->toContain('## Sık Sorulan Sorular')->toContain('[Nasıl başlarım?]('.SiteFixtures::url('/faq/').'#faq-general)')
        ->toContain('## Planlar')->toContain('[Pro]('.SiteFixtures::url('/'.PricingFixtures::PRICING_SLUGS['tr'].'/pro.md').')')
        ->not->toContain('Hidden tr')
        ->and($full)->toContain('Kaydolun.')->toContain('Section: Blog');
});

it('limits the blog section to the twenty latest posts', function () {
    BlogFixtures::index();

    foreach (range(1, 22) as $i) {
        BlogFixtures::post("p-{$i}", now()->subDays($i));
    }

    $llms = $this->get('/llms.txt')->getContent();

    expect(substr_count($llms, '/blog/p-'))->toBe(20)
        ->and($llms)->toContain('/blog/p-1.md)')->not->toContain('/blog/p-21.md)');
});
