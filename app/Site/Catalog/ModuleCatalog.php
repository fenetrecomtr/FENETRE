<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Enums\Cms\CatalogSubject;
use App\Models\Module;
use App\Models\Plan;
use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Rendering\SiteContext;
use App\Support\Site\ModuleBlurbs;

/**
 * Sitede gösterilen modüller: etkin modüller, dahil oldukları planlar, seçili para birimi/dönemdeki ek modül fiyatları
 * ve satın alınabilirlik durumu. Katalog yalnız OKUNUR; sorgu sayısı modül sayısından bağımsızdır ve sayfa başına bir kez hesaplanır.
 */
final class ModuleCatalog
{
    public function __construct(
        private readonly PriceSelector $selector,
        private readonly PriceBook $prices,
        private readonly PriceFormatter $formatter,
        private readonly CatalogLinks $links,
        private readonly ModuleBlurbs $blurbs,
        private readonly PageMemo $memo,
    ) {}

    /** @return list<ModuleOffer> Katalog sırasıyla etkin modüller. */
    public function offers(SiteContext $context): array
    {
        return $this->memo->remember($context, 'module-offers', fn (): array => $this->build($context));
    }

    /**
     * Modül dizininin modülleri: anahtarlar verildiyse yalnız onlar, verilen sırayla; verilmediyse tümü.
     *
     * @param  list<string>  $keys
     * @return list<ModuleOffer>
     */
    public function chosen(SiteContext $context, array $keys): array
    {
        $all = $this->offers($context);

        if ($keys === []) {
            return $all;
        }

        $byKey = [];

        foreach ($all as $module) {
            $byKey[$module->key] = $module;
        }

        $picked = array_values(array_filter(array_map(fn (string $key): ?ModuleOffer => $byKey[$key] ?? null, array_unique($keys))));

        // Seçimdeki hiçbir anahtar bilinmiyorsa (yazım hatası, kaldırılmış modül) blok sessizce kaybolmaz: tüm dizin gösterilir.
        return $picked !== [] ? $picked : $all;
    }

    /**
     * Dizin satırının durum/fiyat etiketi. Teklif usulü durum fiyattan ÖNCE değerlendirilir: satın alınamayan modülde
     * tutar hiçbir koşulda yazılmaz.
     */
    public function label(ModuleOffer $module, bool $showPrices, string $locale): string
    {
        return match (true) {
            $module->status === ModuleOffer::CONTACT => (string) __('site_catalog.module.contact_only', [], $locale),
            $showPrices && $module->price !== null => trim($module->price.' '.$module->period),
            default => (string) __('site_catalog.module.addon', [], $locale),
        };
    }

    public function find(SiteContext $context, int $moduleId): ?ModuleOffer
    {
        foreach ($this->offers($context) as $offer) {
            if ($offer->id === $moduleId) {
                return $offer;
            }
        }

        return null;
    }

    /** @return list<ModuleOffer> */
    private function build(SiteContext $context): array
    {
        $locale = $context->locale;
        $selection = $this->selector->for($context);
        $unitPrices = $this->prices->unitPrices($selection->currency, $selection->period);
        $modulePaths = $this->links->profilePaths($context, CatalogSubject::Module);
        $planPaths = $this->links->profilePaths($context, CatalogSubject::Plan);

        $modules = Module::query()
            ->where('is_active', true)
            ->with(['plans' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $blurbs = $this->blurbs->for(array_values($modules->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()), $locale);
        $offers = [];

        foreach ($modules as $module) {
            // Satın alınamayan (teklif usulü) modülün fiyat satırı olsa bile siteye hiçbir tutar verilmez.
            $amount = $module->is_purchasable ? ($unitPrices[PriceBook::key(ItemKind::Module, $module->id)] ?? null) : null;
            $description = trim((string) $module->getTranslation('description', $locale, true));

            $offers[] = new ModuleOffer(
                id: $module->id,
                key: $module->key,
                name: trim((string) $module->getTranslation('name', $locale, true)),
                description: ($description !== '' ? $description : ($blurbs[$module->id] ?? '')) ?: null,
                purchasable: $module->is_purchasable,
                amount: $amount,
                price: $amount === null ? null : $this->formatter->amount($amount, $selection->currency, $locale),
                period: $amount === null ? null : $this->formatter->period($selection->period, $locale),
                profileHref: $modulePaths[$module->id] ?? null,
                plans: array_values($module->plans->map(fn (Plan $plan): array => ['name' => trim((string) $plan->getTranslation('name', $locale, true)), 'href' => $planPaths[$plan->id] ?? null])->all()),
                status: $this->status($module, $amount),
            );
        }

        return $offers;
    }

    private function status(Module $module, ?string $amount): string
    {
        return match (true) {
            ! $module->is_purchasable => ModuleOffer::CONTACT,
            $amount !== null => ModuleOffer::PRICED,
            default => ModuleOffer::ADDON,
        };
    }
}
