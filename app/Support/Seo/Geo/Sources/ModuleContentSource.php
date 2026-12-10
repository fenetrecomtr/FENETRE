<?php

namespace App\Support\Seo\Geo\Sources;

use App\Models\Module;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\SiteIdentity;

/** Etkin ürün modülleri: ad, açıklama ve (yalnız satın alınabilen modülde) fiyat satırları. */
final class ModuleContentSource implements ContentSource
{
    public function key(): string
    {
        return 'modules';
    }

    public function label(string $locale): string
    {
        return __('seo.llms.sections.modules', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        foreach (Module::query()->with('prices')->where('is_active', true)->orderBy('sort_order')->get() as $module) {
            $description = (string) $module->getTranslation('description', $locale, true);
            // Teklif usulü modülün fiyat satırları makine-okur çıktıya da yazılmaz.
            $lines = ! $module->is_purchasable ? [] : $module->prices->map(
                fn ($price): string => '- '.$price->billing_period->labelIn($locale).': '.$price->money()->format($locale)
            )->all();

            yield new LlmsItem(
                title: (string) $module->getTranslation('name', $locale, true),
                url: null, // Adresi yol dizininden `LinkedCatalogContentSource` verir (yayımlı katalog profili yoksa bağlantı yazılmaz).
                summary: $description,
                markdown: trim($description."\n\n".implode("\n", $lines)),
                updatedAt: $module->updated_at,
            );
        }
    }
}
