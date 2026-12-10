<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Illuminate\Support\Facades\Lang;

/**
 * Menü bütünlüğü: gruplar sabit sırada ve çevrilmiş, her kaynak/sayfa bildirilmiş bir grupta, hiçbir rol kendi
 * izni olmayan bir menü öğesi görmez.
 */
function integrationNavigation(UserRole $role): array
{
    test()->actingAs(User::factory()->{$role->value}()->create());
    Filament::setCurrentPanel('admin');
    // Menü yöneticisi ilk çağrıda kullanıcıya göre kurulup saklanır; her rol için yeniden kurulmalıdır.
    app()->forgetInstance(NavigationManager::class);

    $labels = [];

    foreach (Filament::getNavigation() as $group) {
        /** @var NavigationGroup $group */
        foreach ($group->getItems() as $item) {
            /** @var NavigationItem $item */
            $labels[(string) $group->getLabel()][] = (string) $item->getLabel();
        }
    }

    return $labels;
}

it('translates every navigation group in all locales', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        foreach (AdminPanelProvider::NAVIGATION_GROUPS as $group) {
            // Yedek dile düşmeden: grup adı bu dilin kendi dosyasında bulunmalıdır.
            expect(Lang::hasForLocale("navigation.{$group}", $locale))->toBeTrue("navigation.{$group} eksik: {$locale}");
        }
    }
});

it('puts every resource and page navigation item into a declared group', function () {
    test()->actingAs(User::factory()->owner()->create());
    Filament::setCurrentPanel('admin');

    $declared = array_map(fn (string $group): string => __("navigation.{$group}"), AdminPanelProvider::NAVIGATION_GROUPS);
    $stray = [];

    foreach ([...Filament::getResources(), ...Filament::getPages()] as $class) {
        $group = $class::getNavigationGroup();

        if ($group !== null && ! in_array((string) $group, $declared, true)) {
            $stray[] = $class.' => '.$group;
        }
    }

    expect($stray)->toBe([]);
});

it('orders the visible navigation groups by the declared sequence', function () {
    $declared = array_map(fn (string $group): string => __("navigation.{$group}"), AdminPanelProvider::NAVIGATION_GROUPS);
    $visible = array_values(array_filter(array_keys(integrationNavigation(UserRole::Owner)), fn (string $label): bool => $label !== ''));
    $positions = array_map(fn (string $label): int|false => array_search($label, $declared, true), $visible);

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('shows each role only a subset of what the owner sees', function () {
    $owner = integrationNavigation(UserRole::Owner);

    foreach ([UserRole::Admin, UserRole::Editor, UserRole::Support, UserRole::Viewer] as $role) {
        $visible = integrationNavigation($role);

        foreach ($visible as $group => $items) {
            expect($owner)->toHaveKey($group)
                ->and(array_diff($items, $owner[$group]))->toBe([], "{$role->value} / {$group}");
        }
    }

    expect(array_sum(array_map('count', integrationNavigation(UserRole::Viewer))))->toBeLessThan(array_sum(array_map('count', $owner)));
});
