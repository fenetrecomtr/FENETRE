<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Site\Catalog\Data\Cta;
use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Catalog\Data\ProfileView;
use App\Site\Rendering\SiteContext;

/**
 * Plan ve modül profil sayfalarının verisi: profil metni (başlık, slogan, özet, özellikler) + katalogdan fiyat, dahil
 * modüller / dahil olduğu planlar, çağrı düğmesi ve Product yapısal verisi. Profil, bağlı katalog kaydı etkin değilse
 * (pasif ya da silinmiş) görünüm üretmez; çağıran 404 verir.
 */
final class CatalogProfilePresenter
{
    public function __construct(
        private readonly PlanCatalog $plans,
        private readonly ModuleCatalog $modules,
        private readonly CatalogJsonLd $jsonLd,
        private readonly CatalogLinks $links,
        private readonly PriceSelector $selector,
        private readonly PriceBook $prices,
        private readonly PriceFormatter $formatter,
        private readonly SectionKit $kit,
        private readonly AnnualPricing $annualPricing,
    ) {}

    public function present(SiteContext $context, CatalogProfile $profile, CatalogProfileTranslation $translation, string $url): ?ProfileView
    {
        return match ($profile->profilable_type) {
            CatalogSubject::Plan => $this->plan($context, $profile, $translation, $url),
            CatalogSubject::Module => $this->module($context, $profile, $translation, $url),
        };
    }

    private function plan(SiteContext $context, CatalogProfile $profile, CatalogProfileTranslation $translation, string $url): ?ProfileView
    {
        $plan = $this->plans->find($context, $profile->profilable_id);

        if ($plan === null) {
            return null;
        }

        return new ProfileView(
            data: [
                ...$this->common($context, $translation, 'plan'),
                'annual' => null,
                'plan' => $plan,
                'module' => null,
                'plans' => [],
                'cta' => $plan->cta,
            ],
            node: $this->jsonLd->product($context, ItemKind::Plan, $plan->id, $plan->purchasable, $translation->headline, $this->description($translation, $plan->description), $url),
            seoVariables: $this->variables('plan_name', $plan->name, $translation, ItemKind::Plan, $plan->id, true, $context),
        );
    }

    private function module(SiteContext $context, CatalogProfile $profile, CatalogProfileTranslation $translation, string $url): ?ProfileView
    {
        $module = $this->modules->find($context, $profile->profilable_id);

        if ($module === null) {
            return null;
        }

        $including = array_values(array_filter($this->plans->offers($context), fn (PlanOffer $plan): bool => in_array($module->id, $plan->moduleIds, true)));
        // Teklif usulü modülde tutar yazılmadığı gibi tasarruf da yazılmaz.
        $annual = $module->price === null ? null : $this->annualPricing->for($context, ItemKind::Module, $module->id);

        return new ProfileView(
            data: [
                ...$this->common($context, $translation, 'module'),
                'annual' => $annual,
                'annualPercent' => $annual === null || $annual->percent === 0 ? null : $annual->percent,
                'plan' => null,
                'module' => $module,
                'plans' => $including,
                'cta' => $this->moduleCta($context, $module),
            ],
            node: $this->jsonLd->product($context, ItemKind::Module, $module->id, $module->purchasable, $translation->headline, $this->description($translation, $module->description), $url),
            seoVariables: $this->variables('module_name', $module->name, $translation, ItemKind::Module, $module->id, $module->purchasable, $context),
        );
    }

    /**
     * Profil sayfalarının ortak şablon verisi.
     *
     * @return array<string, mixed>
     */
    private function common(SiteContext $context, CatalogProfileTranslation $translation, string $subject): array
    {
        return [
            ...$this->kit->shared($context, withControls: true),
            'subject' => $subject,
            'eyebrow' => __('site_catalog.subject.'.$subject, [], $context->locale),
            'headline' => $translation->headline,
            'tagline' => filled($translation->tagline) ? (string) $translation->tagline : null,
            'summary' => filled($translation->summary) ? (string) $translation->summary : null,
            'features' => $this->features($translation),
        ];
    }

    /**
     * Satın alınabilir ek modül: planlara (fiyatlara) yönlendirir, çünkü ödeme sayfası modülü bir plana ek olarak satar.
     * Satın alınamayan modül teklif usulüdür: iletişim sayfası.
     */
    private function moduleCta(SiteContext $context, ModuleOffer $module): Cta
    {
        $pricing = $module->purchasable ? $this->links->index($context, CatalogSubject::Plan) : null;

        return $pricing === null
            ? new Cta(__('site_catalog.module.contact', [], $context->locale), $this->links->contact($context), primary: true)
            : new Cta(__('site_catalog.module.see_plans', [], $context->locale), $pricing, primary: true);
    }

    /** Profil özet alanı yoksa katalog açıklaması meta açıklama için de kullanılır. */
    private function description(CatalogProfileTranslation $translation, ?string $fallback): ?string
    {
        return filled($translation->summary) ? (string) $translation->summary : $fallback;
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    private function features(CatalogProfileTranslation $translation): array
    {
        return collect((array) $translation->features)
            ->filter(fn (mixed $feature): bool => is_array($feature) && filled($feature['title'] ?? null))
            ->map(fn (array $feature): array => ['title' => (string) $feature['title'], 'text' => (string) ($feature['text'] ?? '')])
            ->values()
            ->all();
    }

    /**
     * SEO şablon değişkenleri: fiyat ve para birimi sorgudan bağımsız varsayılan seçimdendir (kanonik adres tek biçim).
     * `$quotable` kapalıysa (satın alınamayan modül) fiyat değişkenleri boş kalır; meta açıklamaya tutar sızmaz.
     *
     * @return array<string, string>
     */
    private function variables(string $nameKey, string $name, CatalogProfileTranslation $translation, ItemKind $kind, int $id, bool $quotable, SiteContext $context): array
    {
        $default = $this->selector->defaultFor($context->locale);
        $amount = $quotable ? ($this->prices->unitPrices($default->currency, $default->period)[PriceBook::key($kind, $id)] ?? null) : null;

        return array_filter([
            $nameKey => $name,
            'tagline' => (string) $translation->tagline,
            'excerpt' => (string) $translation->summary,
            'price' => $amount === null ? '' : $this->formatter->amount($amount, $default->currency, $context->locale),
            'currency' => $amount === null ? '' : $default->currency,
        ], fn (string $value): bool => $value !== '');
    }
}
