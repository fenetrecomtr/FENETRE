<?php

use App\Enums\Cms\PageKind;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Pages\Pages\ListPages;
use App\Filament\Resources\Cms\Services\Navigation\ServiceNavigation;
use App\Filament\Resources\Cms\Services\Pages\CreateService;
use App\Filament\Resources\Cms\Services\Pages\ListServices;
use App\Filament\Resources\Cms\Services\ServiceResource;
use App\Filament\Widgets\Dashboard\ServicesSummary;
use App\Models\Cms\Page;
use App\Models\User;
use Livewire\Livewire;
use Tests\Feature\Cms\CmsFixtures;

/*
| Hizmetler kendi başına çalışır: ayrı yönetim ekranı ve menü grubu, genel "Sayfalar" listesinden ayrı, kontrol panelinde özeti var.
*/

/** Üç seviyeli örnek ağaç: ana çatı > alt çatı > alt sayfa. */
function servicesTree(): Page
{
    $root = CmsFixtures::page(PageKind::Service, ['tr' => 'hizmetlerimiz'], false);
    $branch = CmsFixtures::page(PageKind::Service, ['tr' => 'web-cozumleri'], false, $root);
    CmsFixtures::page(PageKind::Service, ['tr' => 'web-tasarim'], true, $branch);

    return $branch;
}

/** Kenar çubuğunda etiketi verilen öğe seçili mi? */
function sidebarItemIsActive(string $html, string $label): bool
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $items = (new DOMXPath($dom))->query("//li[contains(@class,'fi-sidebar-item')][.//span[contains(@class,'fi-sidebar-item-label')][normalize-space(.)='{$label}']]");

    foreach ($items as $item) {
        if (str_contains((string) $item->getAttribute('class'), 'fi-active')) {
            return true;
        }
    }

    return false;
}

/**
 * Kenar çubuğu grup etiketleri, görünüm sırasıyla.
 *
 * @return list<string>
 */
function sidebarGroupLabels(string $html): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $labels = [];

    foreach ((new DOMXPath($dom))->query("//span[contains(@class,'fi-sidebar-group-label')]") as $node) {
        $labels[] = trim($node->textContent);
    }

    return $labels;
}

it('lists services on their own screen and keeps them out of the generic pages list', function () {
    servicesTree();
    $other = CmsFixtures::page(PageKind::Standard, ['tr' => 'referanslarimiz'], false);
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords(Page::query()->where('kind', PageKind::Service->value)->get())
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(ListPages::class)
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords(Page::query()->where('kind', PageKind::Service->value)->get());
});

it('opens a service only through the services screen', function () {
    $branch = servicesTree();
    $this->actingAs(User::factory()->owner()->create());

    $this->get(ServiceResource::getUrl('edit', ['record' => $branch]))->assertOk();
    $this->get(PageResource::getUrl('edit', ['record' => $branch]))->assertNotFound();
});

it('creates a service of the service kind with a service parent', function () {
    $root = CmsFixtures::page(PageKind::Service, ['tr' => 'hizmetlerimiz'], false);
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CreateService::class)
        ->fillForm(['parent_id' => $root->getKey(), 'translations.tr.title' => 'Web Çözümleri', 'translations.tr.slug' => 'web-cozumleri'])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = Page::query()->where('parent_id', $root->getKey())->firstOrFail();

    expect($created->kind)->toBe(PageKind::Service);
});

it('builds root, branch and leaf items for the services sidebar group', function () {
    servicesTree();

    $items = ServiceNavigation::items();

    expect($items)->toHaveCount(2)
        ->and($items[0]->getLabel())->toBe('Hizmetlerimiz')
        ->and($items[1]->getLabel())->toBe('Web-cozumleri')
        ->and($items[1]->getChildItems())->toHaveCount(1)
        ->and($items[1]->getChildItems()[0]->getLabel())->toBe('Web-tasarim');
});

it('shows a services sidebar group after the content group and never highlights pages for a service', function () {
    $branch = servicesTree();
    $other = CmsFixtures::page(PageKind::Standard, ['tr' => 'referanslarimiz'], false);
    $this->actingAs(User::factory()->owner()->create());

    $service = $this->get(ServiceResource::getUrl('edit', ['record' => $branch]))->assertOk()->getContent();
    $regular = $this->get(PageResource::getUrl('edit', ['record' => $other]))->assertOk()->getContent();

    $groups = sidebarGroupLabels($service);

    expect(array_search('Hizmetlerimiz', $groups, true))->toBe(array_search('İçerik', $groups, true) + 1)
        ->and(sidebarItemIsActive($service, 'Sayfalar'))->toBeFalse()
        ->and(sidebarItemIsActive($service, 'Web-cozumleri'))->toBeTrue()
        ->and(sidebarItemIsActive($regular, 'Sayfalar'))->toBeTrue();
});

it('summarises total, published and draft services on the dashboard', function () {
    servicesTree();
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ServicesSummary::class)
        ->assertSeeInOrder(['Toplam Hizmet', '3', 'Yayında', '1', 'Taslak', '2']);
});

it('hides the services summary from users without page access', function () {
    $this->actingAs(User::factory()->viewer()->inactive()->create());

    expect(ServicesSummary::canView())->toBeFalse();
});

it('shows the services summary to viewers with page access', function () {
    $this->actingAs(User::factory()->viewer()->create());

    expect(ServicesSummary::canView())->toBeTrue();
});
