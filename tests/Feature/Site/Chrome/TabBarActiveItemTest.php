<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Site\Rendering\Chrome\StarterMenu;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Alt sekme çubuğunda tek etkin öge: aynı adres birden çok menü dalında geçse de (başlangıç menü ağacı) yalnız bir sekme
| etkin, en çok bir bağlantı "geçerli sayfa"dır.
*/

beforeEach(function () {
    $pages = [
        PageKind::Home->value => '', PageKind::About->value => 'hakkimizda', PageKind::Faq->value => 'sss',
        PageKind::ModulesIndex->value => 'moduller', PageKind::ProductErp->value => 'erp', PageKind::ProductCrm->value => 'crm',
        PageKind::Pricing->value => 'fiyatlandirma', PageKind::Compare->value => 'karsilastirma',
        PageKind::BlogIndex->value => 'blog', PageKind::Contact->value => 'iletisim',
    ];

    foreach ($pages as $kind => $slug) {
        SiteFixtures::everywhere(PageKind::from($kind), $slug);
    }

    ChromeFixtures::menu(MenuKey::Header);

    expect(app(StarterMenu::class)->install())->toBeGreaterThan(0);
});

/** Sayfadaki alt sekme çubuğu işaretlemesi. */
function tabBarMarkup(string $html): string
{
    preg_match('#<nav[^>]*class="ui-tabbar.*?</nav>#s', $html, $match);

    return $match[0] ?? '';
}

it('marks exactly one active item and at most one current link', function (string $path) {
    $bar = tabBarMarkup($this->get($path)->assertOk()->getContent());

    expect($bar)->not->toBe('')
        ->and(substr_count($bar, 'data-active="true"'))->toBe(1)
        ->and(substr_count($bar, 'aria-current="page"'))->toBeLessThanOrEqual(1);
})->with(['/', '/iletisim/', '/erp/', '/crm/', '/fiyatlandirma/', '/moduller/', '/hakkimizda/', '/blog/']);

it('keeps the name of a heading without a link when a child page is open', function () {
    $bar = tabBarMarkup($this->get('/crm/')->assertOk()->getContent());

    preg_match('#<a[^>]*data-active="true"[^>]*>.*?</a>#s', $bar, $active);

    expect($active[0] ?? '')->toContain(e((string) __('site_chrome.starter.erp_crm', [], 'tr')))
        ->and($active[0] ?? '')->not->toContain('aria-current="page"');
});

it('prefers the exact address over a branch that lists it as a child', function () {
    $bar = tabBarMarkup($this->get('/iletisim/')->assertOk()->getContent());

    preg_match('#<a[^>]*data-active="true"[^>]*>#s', $bar, $active);

    expect($active[0] ?? '')->toContain('href="/iletisim/"')->toContain('aria-current="page"');
});
