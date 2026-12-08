<?php

namespace Tests\Feature\Site\Pricing;

use App\Enums\Cms\CatalogSubject;
use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Models\Module;
use App\Models\Plan;
use Tests\Feature\Site\SiteFixtures;

/** Fiyat, karşılaştırma ve katalog testlerinin veri kurucuları. */
final class PricingFixtures
{
    /** Yerelleşmiş fiyat sayfası slug'ları (dil => slug). */
    public const PRICING_SLUGS = ['tr' => 'fiyatlar', 'en' => 'pricing', 'de' => 'preise', 'fr' => 'tarifs', 'nl' => 'prijzen'];

    /**
     * Her dilde aynı metni veren çok dilli alan değeri.
     *
     * @return array<string, string>
     */
    public static function all(string $text): array
    {
        return array_fill_keys(array_keys(config('locales.supported')), $text);
    }

    /**
     * Plan oluşturur.
     *
     * @param  array<string, array<string, string>>  $prices  Para birimi => dönem => tutar.
     * @param  list<Module>  $modules
     */
    public static function plan(string $code, string $name, array $prices = [], array $modules = [], bool $featured = false, bool $active = true, int $sort = 0, bool $purchasable = true): Plan
    {
        $plan = Plan::create([
            'code' => $code,
            'name' => self::all($name),
            'description' => self::all("{$name} description"),
            'is_active' => $active,
            'is_featured' => $featured,
            'sort_order' => $sort,
            'is_purchasable' => $purchasable,
        ]);

        foreach ($prices as $currency => $periods) {
            foreach ($periods as $period => $amount) {
                $plan->prices()->create(['currency' => $currency, 'billing_period' => $period, 'amount' => $amount]);
            }
        }

        $plan->modules()->sync(array_map(fn (Module $module): int => $module->getKey(), $modules));

        return $plan->refresh();
    }

    /**
     * Modül oluşturur.
     *
     * @param  array<string, array<string, string>>  $prices  Para birimi => dönem => tutar.
     */
    public static function module(string $key, string $name, array $prices = [], bool $purchasable = true, bool $active = true, int $sort = 0): Module
    {
        $module = Module::create([
            'key' => $key,
            'name' => self::all($name),
            'description' => self::all("{$name} description"),
            'is_active' => $active,
            'sort_order' => $sort,
            'is_purchasable' => $purchasable,
        ]);

        foreach ($prices as $currency => $periods) {
            foreach ($periods as $period => $amount) {
                $module->prices()->create(['currency' => $currency, 'billing_period' => $period, 'amount' => $amount]);
            }
        }

        return $module->refresh();
    }

    /** Beş dilde yayımlı fiyat sayfası (fiyat tablosu bloğu varsayılan olarak eklenir). */
    public static function pricingPage(): Page
    {
        return SiteFixtures::page(PageKind::Pricing, self::PRICING_SLUGS);
    }

    /**
     * Plan/modül için beş dilde yayımlı tanıtım sayfası.
     *
     * @param  array<string, string>  $slugs  Dil => slug.
     */
    public static function profile(Plan|Module $subject, array $slugs, string $headline, array $blocks = [], ?array $features = null): CatalogProfile
    {
        $profile = CatalogProfile::factory()->create([
            'profilable_type' => $subject instanceof Plan ? CatalogSubject::Plan : CatalogSubject::Module,
            'profilable_id' => $subject->getKey(),
        ]);

        foreach ($slugs as $locale => $slug) {
            CatalogProfileTranslation::factory()->locale($locale)->published()->create([
                'profile_id' => $profile->getKey(),
                'slug' => $slug,
                'headline' => "{$headline} {$locale}",
                'tagline' => "{$headline} tagline",
                'summary' => "{$headline} summary",
                'blocks' => $blocks,
                'features' => $features,
            ]);
        }

        return $profile->refresh();
    }
}
