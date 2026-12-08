<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Site\Rendering\Chrome\StarterMenu;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Üst bar ve mobil panelde tek etkin kök: aynı adres birden çok menü dalında geçse de (başlangıç menü ağacı) yalnız bir kök
| "geçerli bölüm", en çok bir bağlantı "geçerli sayfa"dır; geniş menünün alt şeridi hiç işaretlenmez.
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

    $module = PricingFixtures::module('manufacturing', 'Manufacturing');
    PricingFixtures::profile($module, array_fill_keys(array_keys(config('locales.supported')), 'uretim'), 'Manufacturing');
    ChromeFixtures::menu(MenuKey::Header);
    app(StarterMenu::class)->install();
});

/** @return array{roots: int, current: int, foot: int} Verilen gezinti kabındaki etkin kök, geçerli sayfa ve işaretli alt şerit sayısı. */
function navMarks(string $html, string $container): array
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$html);
    $xpath = new DOMXPath($document);
    $scope = '//*[contains(concat(" ", normalize-space(@class), " "), " '.$container.' ")]';
    $count = fn (string $query): int => $xpath->query($scope.$query)->length;
    $roots = $container === 'ui-header-nav'
        ? $count('//details[contains(@class, "ui-nav-disclosure")][@data-active]') + $count('//a[contains(@class, "ui-nav-link")][@aria-current="page"]')
        : $count('//details[contains(@class, "ui-mobile-group")][@open]') + $count('//a[contains(@class, "ui-mobile-link")][@aria-current="page"]');

    return [
        'roots' => $roots,
        'current' => $count('//a[@aria-current="page"]'),
        'foot' => $count('//*[contains(@class, "ui-mega-foot")]//a[@aria-current]'),
    ];
}

it('marks exactly one root and at most one current link in the header', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();
    $desktop = navMarks($html, 'ui-header-nav');

    expect($desktop['roots'])->toBe(1)
        ->and($desktop['current'])->toBeLessThanOrEqual(1)
        ->and($desktop['foot'])->toBe(0)
        ->and(navMarks($html, 'ui-mobile-menu-panel')['current'])->toBeLessThanOrEqual(1);
})->with(['/iletisim/', '/de/iletisim/', '/erp/', '/crm/', '/moduller/', '/moduller/uretim/', '/hakkimizda/']);

it('marks no header root on the home page, which has no entry in the starter menu', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(navMarks($html, 'ui-header-nav'))->toBe(['roots' => 0, 'current' => 0, 'foot' => 0]);
});
