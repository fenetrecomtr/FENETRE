<?php

namespace App\Support\Seo\Geo\Sources;

use App\Models\Plan;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\SiteIdentity;

/** Etkin planlar: ad, açıklama ve fiyat satırları. */
final class PlanContentSource implements ContentSource
{
    public function key(): string
    {
        return 'plans';
    }

    public function label(string $locale): string
    {
        return __('seo.llms.sections.plans', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        foreach (Plan::query()
            ->with(['prices', 'modules' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get() as $plan) {
            $name = (string) $plan->getTranslation('name', $locale, true);
            $description = (string) $plan->getTranslation('description', $locale, true);
            $lines = [];

            foreach ($plan->prices as $price) {
                $lines[] = '- '.$price->billing_period->labelIn($locale).': '.$price->money()->format($locale);
            }

            $modules = $plan->modules->map(fn ($module): string => (string) $module->getTranslation('name', $locale, true))->filter()->all();

            if ($modules !== []) {
                $lines[] = '- '.__('seo.llms.included_modules', [], $locale).': '.implode(', ', $modules);
            }

            yield new LlmsItem(
                title: $name,
                url: null, // Adresi yol dizininden `LinkedCatalogContentSource` verir (yayımlı katalog profili yoksa bağlantı yazılmaz).
                summary: $description,
                markdown: trim($description."\n\n".implode("\n", $lines)),
                updatedAt: $plan->updated_at,
            );
        }
    }
}
