<?php

namespace Tests\Feature\Site\Chrome;

use App\Enums\Cms\MenuItemType;
use App\Enums\Cms\MenuKey;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;

/** Sayfa kabuğu testlerinin menü kurucuları. */
final class ChromeFixtures
{
    public static function menu(MenuKey $key): Menu
    {
        return Menu::factory()->create(['key' => $key, 'name' => $key->value]);
    }

    /**
     * Sayfaya bağlı menü ögesi.
     *
     * @param  array<string, string>  $label  Dil => etiket.
     * @param  array<string, mixed>  $extra
     */
    public static function pageItem(Menu $menu, Page $page, array $label, int $order, ?MenuItem $parent = null, array $extra = []): MenuItem
    {
        return $menu->items()->create([
            'type' => MenuItemType::Page, 'target_id' => $page->getKey(), 'label' => $label,
            'sort_order' => $order, 'parent_id' => $parent?->getKey(), ...$extra,
        ]);
    }

    /**
     * Bağlantısız grup başlığı.
     *
     * @param  array<string, string>  $label
     */
    public static function heading(Menu $menu, MenuItem $parent, array $label, int $order): MenuItem
    {
        return $menu->items()->create(['type' => MenuItemType::Label, 'label' => $label, 'sort_order' => $order, 'parent_id' => $parent->getKey()]);
    }

    /** Dilin site yolu önekini verir (`/slug/` ana dilde, `/en/slug/` diğerlerinde). */
    public static function path(string $locale, string $slug): string
    {
        return $locale === config('locales.default') ? "/{$slug}/" : "/{$locale}/{$slug}/";
    }
}
