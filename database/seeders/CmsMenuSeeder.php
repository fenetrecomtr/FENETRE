<?php

namespace Database\Seeders;

use App\Enums\Cms\MenuKey;
use App\Models\Cms\Menu;
use App\Site\Rendering\Chrome\StarterMenu;
use Illuminate\Database\Seeder;

/**
 * Menü konumlarını (üst menü, alt bilgi sütunları...) oluşturur ve BOŞ üst menüye başlangıç ağacını kurar (`StarterMenu`;
 * sistem sayfaları önce tohumlanmış olmalıdır). Öğeler panelden düzenlenir; dolu menüye dokunulmaz, yeniden çalıştırmak güvenlidir.
 */
class CmsMenuSeeder extends Seeder
{
    public function run(): void
    {
        foreach (MenuKey::cases() as $key) {
            Menu::query()->firstOrCreate(
                ['key' => $key->value],
                ['name' => trans('cms.menu_keys.'.$key->value, [], config('locales.source'))],
            );
        }

        app(StarterMenu::class)->install();
    }
}
