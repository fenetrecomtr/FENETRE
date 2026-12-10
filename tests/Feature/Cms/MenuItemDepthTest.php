<?php

use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;

it('keeps menus at two levels: no self parent and no nesting of items that have children', function () {
    $menu = Menu::factory()->create();
    $parent = $menu->items()->create(['type' => 'label', 'label' => ['tr' => 'Ust'], 'sort_order' => 1]);
    $other = $menu->items()->create(['type' => 'label', 'label' => ['tr' => 'Diger'], 'sort_order' => 2]);
    $child = $menu->items()->create(['type' => 'label', 'label' => ['tr' => 'Alt'], 'sort_order' => 1, 'parent_id' => $parent->getKey()]);

    expect(fn () => $other->update(['parent_id' => $other->getKey()]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $parent->update(['parent_id' => $other->getKey()]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $menu->items()->create(['type' => 'label', 'label' => ['tr' => 'Tor'], 'sort_order' => 1, 'parent_id' => $child->getKey()]))->toThrow(InvalidArgumentException::class);

    expect(MenuItem::query()->count())->toBe(3);
});
