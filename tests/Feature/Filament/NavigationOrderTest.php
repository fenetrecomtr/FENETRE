<?php

use Filament\Facades\Filament;

/*
| Menü sırası sabit ve evrenseldir (docs/04-navigation.md): aynı menü grubunda iki öğe aynı sıra değerini taşımaz,
| yoksa aralarındaki sıra tanımsız kalır.
*/

it('gives every navigation item of a group a unique sort value', function () {
    $panel = Filament::getPanel('admin');
    $groups = [];

    foreach ([...$panel->getResources(), ...$panel->getPages()] as $class) {
        if (! $class::shouldRegisterNavigation() && $class::getNavigationSort() === null) {
            continue;
        }

        $group = (string) $class::getNavigationGroup();
        $sort = $class::getNavigationSort();

        if ($sort !== null) {
            $groups[$group][$sort][] = $class;
        }
    }

    $duplicates = [];

    foreach ($groups as $group => $bySort) {
        foreach ($bySort as $sort => $classes) {
            if (count($classes) > 1) {
                $duplicates[] = "{$group} / {$sort}: ".implode(', ', $classes);
            }
        }
    }

    expect($duplicates)->toBe([]);
});
