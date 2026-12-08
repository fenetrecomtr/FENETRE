<?php

use App\Enums\Cms\CatalogSubject;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\SiteRoute;
use App\Models\Cms\Tag;
use App\Models\Plan;
use App\Site\Exceptions\InvalidSlugException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Routing\SiteRouteRegistrar;
use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Database\Eloquent\Model;
use Tests\Feature\Cms\CmsFixtures;

/** @return array<string, string> Dil => güncel yol */
function currentPaths(Model $content): array
{
    return SiteRoute::query()
        ->where('routable_type', $content->getMorphClass())->where('routable_id', $content->getKey())
        ->where('is_current', true)->orderBy('locale')->pluck('path', 'locale')->all();
}

it('registers a path per published language and uses the language root for the home page', function () {
    $home = CmsFixtures::page(PageKind::Home, ['tr' => 'ana-sayfa', 'en' => 'home']);
    $about = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'de' => 'ueber-uns']);

    expect(currentPaths($home))->toBe(['en' => '', 'tr' => ''])
        ->and(currentPaths($about))->toBe(['de' => 'ueber-uns', 'tr' => 'hakkimizda']);
});

it('does not register drafts and registers them once published', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'taslak'], published: false);
    expect(currentPaths($page))->toBe([]);

    $page->translationFor('tr')->update(['status' => PublishStatus::Published, 'published_at' => now()->subMinute()]);

    expect(currentPaths($page))->toBe(['tr' => 'taslak']);
});

it('nests child pages under their parent path and drops them with an unavailable parent', function () {
    $erp = CmsFixtures::page(PageKind::ProductErp, ['tr' => 'erp']);
    $stock = CmsFixtures::page(PageKind::Feature, ['tr' => 'stok-yonetimi'], parent: $erp);

    expect(currentPaths($stock))->toBe(['tr' => 'erp/stok-yonetimi']);

    $erp->translationFor('tr')->update(['slug' => 'erp-cozumu']);
    expect(currentPaths($stock))->toBe(['tr' => 'erp-cozumu/stok-yonetimi']);

    $erp->translationFor('tr')->update(['status' => PublishStatus::Draft]);
    expect(currentPaths($stock))->toBe([]);
});

it('keeps the old path as history when a slug changes', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);

    $page->translationFor('tr')->update(['slug' => 'biz-kimiz']);

    expect(currentPaths($page))->toBe(['tr' => 'biz-kimiz'])
        ->and(SiteRoute::query()->where('path', 'hakkimizda')->value('is_current'))->toBeFalse();
});

it('revives its own history when a slug is switched back', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'a']);
    $translation = $page->translationFor('tr');

    $translation->update(['slug' => 'b']);
    $translation->update(['slug' => 'a']);

    expect(currentPaths($page))->toBe(['tr' => 'a'])
        ->and(SiteRoute::query()->where('locale', 'tr')->count())->toBe(2);
});

it('rejects a path that is the current path of other content', function () {
    CmsFixtures::page(PageKind::About, ['tr' => 'ayni']);
    $other = CmsFixtures::page(PageKind::Standard, ['tr' => 'baska']);

    expect(fn () => $other->translationFor('tr')->update(['slug' => 'ayni']))->toThrow(SlugConflictException::class);
});

it('lets new content take over the history path of another', function () {
    $first = CmsFixtures::page(PageKind::Standard, ['tr' => 'eski']);
    $first->translationFor('tr')->update(['slug' => 'yeni']);

    $second = CmsFixtures::page(PageKind::About, ['tr' => 'eski']);

    expect(currentPaths($second))->toBe(['tr' => 'eski'])
        ->and(currentPaths($first))->toBe(['tr' => 'yeni']);
});

it('refuses reserved first segments but allows the fixed search page path', function () {
    expect(fn () => CmsFixtures::page(PageKind::Standard, ['tr' => 'admin']))->toThrow(InvalidSlugException::class);

    $search = CmsFixtures::page(PageKind::Search, ['tr' => 'ara']);
    expect(currentPaths($search))->toBe(['tr' => 'search']);
});

it('builds blog paths from the blog index slug and per language category segments', function () {
    $blog = CmsFixtures::page(PageKind::BlogIndex, ['tr' => 'blog', 'de' => 'blog']);
    $post = CmsFixtures::post(['tr' => 'ilk-yazi', 'de' => 'erster-beitrag', 'en' => 'first-post']);
    $category = PostCategory::factory()->named(['tr' => 'Duyurular', 'de' => 'Neuigkeiten'])->create();
    $tag = Tag::factory()->create(['name' => ['tr' => 'erp'], 'slug' => ['tr' => 'erp']]);
    $author = Author::factory()->create(['slug' => 'ayse-yilmaz']);

    expect(currentPaths($post))->toBe(['de' => 'blog/erster-beitrag', 'tr' => 'blog/ilk-yazi'])
        ->and(currentPaths($category))->toBe(['de' => 'blog/kategorie/neuigkeiten', 'tr' => 'blog/kategori/duyurular'])
        ->and(currentPaths($tag))->toBe(['tr' => 'blog/etiket/erp'])
        ->and(currentPaths($author))->toBe(['de' => 'blog/autor/ayse-yilmaz', 'tr' => 'blog/yazar/ayse-yilmaz']);

    expect($blog->exists)->toBeTrue();
});

it('moves every dependent when the blog index slug changes', function () {
    $blog = CmsFixtures::page(PageKind::BlogIndex, ['tr' => 'blog']);
    $post = CmsFixtures::post(['tr' => 'yazi']);

    $blog->translationFor('tr')->update(['slug' => 'gunluk']);

    expect(currentPaths($post))->toBe(['tr' => 'gunluk/yazi']);
});

it('hides blog content in languages without a published blog index', function () {
    CmsFixtures::page(PageKind::BlogIndex, ['tr' => 'blog']);
    $post = CmsFixtures::post(['tr' => 'yazi', 'en' => 'post']);

    expect(currentPaths($post))->toBe(['tr' => 'blog/yazi']);
});

it('drops soft deleted content and restores it', function () {
    CmsFixtures::page(PageKind::BlogIndex, ['tr' => 'blog']);
    $post = CmsFixtures::post(['tr' => 'yazi']);

    $post->delete();
    expect(currentPaths($post))->toBe([]);

    $post->restore();
    expect(currentPaths($post))->toBe(['tr' => 'blog/yazi']);
});

it('routes plan profiles under the pricing page and requires an active plan', function () {
    CmsFixtures::page(PageKind::Pricing, ['tr' => 'fiyatlandirma']);
    $plan = Plan::query()->create(['code' => 'pro', 'name' => ['tr' => 'Pro'], 'is_active' => true]);
    $profile = CatalogProfile::factory()->create(['profilable_type' => CatalogSubject::Plan, 'profilable_id' => $plan->getKey()]);
    CatalogProfileTranslation::factory()->locale('tr')->published()->create(['profile_id' => $profile->getKey(), 'slug' => 'pro-plan']);

    expect(currentPaths($profile))->toBe(['tr' => 'fiyatlandirma/pro-plan']);

    $plan->update(['is_active' => false]);
    app(SiteRouteRegistrar::class)->sync($profile);

    expect(currentPaths($profile))->toBe([]);
});

it('rebuilds current routes from content and keeps history', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'a']);
    $page->translationFor('tr')->update(['slug' => 'b']);
    SiteRoute::query()->where('is_current', true)->delete();

    $count = app(SiteRouteRegistrar::class)->rebuild();

    expect($count)->toBe(1)->and(currentPaths($page))->toBe(['tr' => 'b'])
        ->and(SiteRoute::query()->where('is_current', false)->count())->toBe(1);
});

it('generates paths and absolute urls from the route index', function () {
    config(['app.url' => 'https://example.test']);
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'de' => 'ueber-uns']);
    $urls = app(SiteUrlGenerator::class);

    expect($urls->path($page, 'de'))->toBe('/de/ueber-uns/')
        ->and($urls->path($page, 'tr'))->toBe('/hakkimizda/')
        ->and($urls->path($page, 'fr'))->toBeNull()
        ->and($urls->alternates($page))->toBe(['de' => '/de/ueber-uns/', 'tr' => '/hakkimizda/'])
        ->and($urls->absolute('tr', 'blog'))->toEndWith('/blog/')
        ->and($urls->absolute('en', ''))->toEndWith('/en/');
});

it('ignores unrelated saves of a page whose translations are drafts', function () {
    $page = Page::factory()->create();
    PageTranslation::factory()->locale('tr')->create(['page_id' => $page->getKey()]);

    $page->update(['sort_order' => 3]);

    expect(SiteRoute::query()->count())->toBe(0);
});

it('releases routes of a permanently deleted post', function () {
    CmsFixtures::page(PageKind::BlogIndex, ['tr' => 'blog']);
    $post = CmsFixtures::post(['tr' => 'yazi']);

    $post->forceDelete();

    expect(SiteRoute::query()->where('is_current', true)->where('routable_type', 'cms_post')->count())->toBe(0);
});

it('uses morph aliases for route owners', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);

    expect(SiteRoute::query()->first()->routable_type)->toBe('cms_page')
        ->and(SiteRoute::query()->first()->routable->is($page))->toBeTrue()
        ->and(Post::factory()->create()->getMorphClass())->toBe('cms_post');
});
