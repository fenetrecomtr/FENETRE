<?php

namespace Database\Seeders;

use App\Enums\Cms\ScreenshotArea;
use App\Models\Cms\Screenshot;
use App\Support\Cms\SeedMedia;
use App\Support\Cms\SeedPlaceholderArt;
use App\Support\Cms\SeedStarterLibrary;
use App\Support\Cms\SeedText;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;

/**
 * Ürün alanları için şematik ekran görüntüsü kayıtları ve görselleri, ayrıca başlangıç medya kütüphanesi (marka yer
 * tutucuları, hizmet / kurumsal / referans / proje görselleri). Görseller betiksiz SVG çizimleridir; gerçek
 * görseller panelden yüklenip değiştirilebilir. Var olan kayda dokunulmaz.
 */
class CmsScreenshotSeeder extends Seeder
{
    /**
     * Anahtar => ürün alanı ve çizim türü.
     *
     * @var array<string, array{area: ScreenshotArea, variant: string}>
     */
    private const SCREENSHOTS = [
        'erp_dashboard' => ['area' => ScreenshotArea::Erp, 'variant' => 'dashboard'],
        'erp_sales' => ['area' => ScreenshotArea::Erp, 'variant' => 'table'],
        'erp_stock' => ['area' => ScreenshotArea::Erp, 'variant' => 'board'],
        'crm_customers' => ['area' => ScreenshotArea::Crm, 'variant' => 'detail'],
        'crm_activities' => ['area' => ScreenshotArea::Crm, 'variant' => 'board'],
        'general_overview' => ['area' => ScreenshotArea::General, 'variant' => 'overview'],
        'general_portals' => ['area' => ScreenshotArea::General, 'variant' => 'portal'],
        'general_reports' => ['area' => ScreenshotArea::General, 'variant' => 'report'],
    ];

    public function run(SeedText $text, SeedMedia $media, SeedStarterLibrary $starter): void
    {
        $locales = Locales::codes();
        $order = 0;

        foreach (self::SCREENSHOTS as $key => $definition) {
            $order++;
            $screenshot = Screenshot::query()->where('key', $key)->first();

            if ($screenshot === null) {
                $screenshot = new Screenshot(['key' => $key, 'area' => $definition['area'], 'sort_order' => $order, 'is_active' => true]);

                foreach (['caption', 'alt'] as $field) {
                    $screenshot->setTranslations($field, array_combine($locales, array_map(
                        fn (string $locale): string => $text->get('cms_seed.screens.'.$key.'.'.$field, $locale),
                        $locales,
                    )));
                }

                $screenshot->save();
            }

            $media->screenshot($screenshot, str_replace('_', '-', $key).'.svg', SeedPlaceholderArt::screen($definition['variant']));
        }

        $starter->seed();
    }
}
