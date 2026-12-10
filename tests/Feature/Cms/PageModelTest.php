<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\SeoMeta;
use App\Site\Exceptions\ProtectedContentException;
use App\Site\Exceptions\StaleContentException;
use Tests\Feature\Cms\CmsFixtures;

it('derives the system key and flag from the page kind', function () {
    $home = Page::factory()->create(['kind' => PageKind::Home]);
    $plain = Page::factory()->create();

    expect($home->key)->toBe('home')->and($home->is_system)->toBeTrue()
        ->and($plain->key)->toBeNull()->and($plain->is_system)->toBeFalse();
});

it('never deletes or re-keys a system page', function () {
    $pricing = Page::factory()->system(PageKind::Pricing)->create();

    expect(fn () => $pricing->delete())->toThrow(ProtectedContentException::class)
        ->and(fn () => Page::query()->find($pricing->getKey())->update(['kind' => PageKind::Faq]))->toThrow(ProtectedContentException::class)
        ->and(fn () => Page::query()->find($pricing->getKey())->update(['key' => 'other']))->toThrow(ProtectedContentException::class);

    $pricing->update(['sort_order' => 4]);
    expect($pricing->refresh()->sort_order)->toBe(4);
});

it('limits the page hierarchy depth and rejects cycles', function () {
    $a = Page::factory()->create();
    $b = Page::factory()->childOf($a)->create();
    $c = Page::factory()->childOf($b)->create();

    expect($c->depth())->toBe(3)
        ->and(fn () => Page::factory()->childOf($c)->create())->toThrow(InvalidArgumentException::class)
        ->and(fn () => $a->update(['parent_id' => $c->getKey()]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $a->update(['parent_id' => $a->getKey()]))->toThrow(InvalidArgumentException::class);
});

it('counts the moved page subtree when checking the hierarchy depth', function () {
    $root = Page::factory()->create();
    $child = Page::factory()->childOf($root)->create();
    $grandchild = Page::factory()->childOf($child)->create();
    $target = Page::factory()->create();
    $targetChild = Page::factory()->childOf($target)->create();

    // `child` (alt ağacı 1 seviye) üçüncü seviyeye taşınırsa dördüncü seviye oluşur.
    expect($grandchild->depth())->toBe(3)
        ->and(fn () => $child->update(['parent_id' => $targetChild->getKey()]))->toThrow(InvalidArgumentException::class);
});

it('rejects unsupported locales on translations', function () {
    expect(fn () => PageTranslation::factory()->locale('xx')->create())->toThrow(InvalidArgumentException::class);
});

it('bumps the optimistic lock version on every update and detects stale edits', function () {
    $translation = PageTranslation::factory()->create();
    expect($translation->lock_version)->toBe(1);

    $translation->update(['title' => 'Yeni']);
    expect($translation->refresh()->lock_version)->toBe(2);

    expect(fn () => $translation->assertFresh(1))->toThrow(StaleContentException::class);
    $translation->assertFresh(2);
    $translation->assertFresh(null);
});

it('limits published scope to live rows whose publish time has come', function () {
    $page = Page::factory()->create();
    PageTranslation::factory()->locale('tr')->published()->create(['page_id' => $page->getKey(), 'slug' => 'a']);
    PageTranslation::factory()->locale('en')->create(['page_id' => $page->getKey(), 'slug' => 'b', 'status' => PublishStatus::Published, 'published_at' => now()->addDay()]);
    PageTranslation::factory()->locale('de')->create(['page_id' => $page->getKey(), 'slug' => 'c']);

    expect($page->publishedLocales())->toBe(['tr'])
        ->and($page->publishedTranslationFor('en'))->toBeNull()
        ->and($page->statusIn('de'))->toBe(PublishStatus::Draft)
        ->and($page->statusIn('fr'))->toBeNull();
});

it('hides translations of a trashed page', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'a']);
    $page->delete();

    expect($page->publishedLocales())->toBe([])->and($page->hasLiveTranslations())->toBeTrue();
});

it('derives reading time and search text from blocks on save', function () {
    $translation = PostTranslation::factory()->create([
        'blocks' => [['type' => 'rich_text', 'data' => ['body' => '<p>'.str_repeat('kelime ', 400).'</p>']]],
    ]);

    expect($translation->reading_minutes)->toBe(3)
        ->and($translation->search_text)->toContain('kelime');
});

it('purges seo rows only when content is permanently deleted', function () {
    $page = Page::factory()->create();
    $page->seo()->create(['locale' => 'tr', 'title' => 'Başlık']);

    $page->delete();
    expect($page->seo()->count())->toBe(1);

    $page->forceDelete();
    expect(SeoMeta::query()->count())->toBe(0);
});
