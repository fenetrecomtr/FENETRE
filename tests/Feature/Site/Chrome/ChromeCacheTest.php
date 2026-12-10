<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Menu;
use App\Models\Cms\PageTranslation;
use App\Site\Settings\SiteSettings;
use App\Support\Lang\OverrideStore;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Sayfa kabuğu önbellek bağı: menü, ayar ve çeviri değişince sayfa önbelleği sayacı (SeoEpoch) artar ve çıktı birebir değişir;
| menüler istek başına en çok iki sorguyla gelir (sıcak istekte menü sorgusu yoktur).
*/

beforeEach(function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
});

it('reflects a menu edit in the page output at once and bumps the epoch', function () {
    $home = SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    $item = ChromeFixtures::pageItem($menu, $home, ['tr' => 'Eski Etiket'], 1);

    $this->get('/');
    $before = SeoEpoch::current();

    expect($this->get('/')->headers->get('X-Page-Cache'))->toBe('hit');

    $item->update(['label' => ['tr' => 'Yeni Etiket']]);

    expect(SeoEpoch::current())->toBeGreaterThan($before);

    $fresh = $this->get('/');

    expect($fresh->headers->get('X-Page-Cache'))->toBe('miss')
        ->and($fresh->getContent())->toContain('Yeni Etiket')->not->toContain('Eski Etiket');
});

it('reflects header call to action, footer text and interface translation edits in the output', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']);
    $settings = app(SiteSettings::class);
    $settings->header_cta = ['label' => ['tr' => 'Teklif İste'], 'target' => 'contact'];
    $settings->footer_text = ['tr' => 'Eski alt metin'];
    $settings->save();

    $first = $this->get('/')->getContent();

    expect($first)->toContain('Teklif İste')->toContain('href="/iletisim/"')->toContain('Eski alt metin');

    $settings->header_cta = ['label' => ['tr' => 'Görüşme Ayarla'], 'target' => 'contact'];
    $settings->footer_text = ['tr' => 'Yeni alt metin'];
    $settings->save();
    app(OverrideStore::class)->put('tr', 'site_chrome', 'tab_home', 'Başlangıç');

    $second = $this->get('/')->getContent();

    expect($second)->toContain('Görüşme Ayarla')->not->toContain('Teklif İste')->toContain('Yeni alt metin')->toContain('Başlangıç');
});

it('hides the header call to action when its target page is not published', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $contact = SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']);
    PageTranslation::query()->where('page_id', $contact->getKey())->update(['status' => 'draft']);
    $settings = app(SiteSettings::class);
    $settings->header_cta = ['label' => ['tr' => 'Teklif İste'], 'target' => 'contact'];
    $settings->save();

    expect($this->get('/')->getContent())->not->toContain('Teklif İste')->not->toContain('href="/iletisim/"');
});

/** Çalışan sorgulardan menü tablolarına dokunanların sayısı. */
function menuQueries(Closure $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();
    $count = count(array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'cms_menu')));
    DB::disableQueryLog();

    return $count;
}

it('reads the menus with no menu query on a warm request and with a count independent of the item count when cold', function () {
    config(['site.page_cache.enabled' => false]);
    SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    $parent = ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Standard, ['tr' => 'ana']), ['tr' => 'Ana'], 1);

    $cold = menuQueries(fn () => $this->get('/'));
    $warm = menuQueries(fn () => $this->get('/'));

    foreach (range(1, 12) as $index) {
        ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Standard, ['tr' => "alt-{$index}"]), ['tr' => "Alt {$index}"], $index + 1, $parent);
    }

    $coldMany = menuQueries(fn () => $this->get('/'));
    $warmMany = menuQueries(fn () => $this->get('/'));

    expect($cold)->toBeLessThanOrEqual(2)
        ->and($coldMany)->toBe($cold)
        ->and($warm)->toBe(0)->and($warmMany)->toBe(0);
});

it('keeps menu queries per request within two even when five menus are filled', function () {
    config(['site.page_cache.enabled' => false]);
    $home = SiteFixtures::everywhere(PageKind::Home, '');

    foreach (MenuKey::cases() as $index => $key) {
        ChromeFixtures::pageItem(ChromeFixtures::menu($key), $home, ['tr' => "Menü {$index}"], 1);
    }

    expect(menuQueries(fn () => $this->get('/')))->toBeLessThanOrEqual(2)
        ->and(Menu::query()->count())->toBe(5);
});
