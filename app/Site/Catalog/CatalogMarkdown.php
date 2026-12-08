<?php

namespace App\Site\Catalog;

use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\MarkdownText;

/**
 * Katalog bloklarının (plan kartları, fiyat tablosu, karşılaştırma, modül dizini) ve profil sayfalarının Markdown ikizi.
 * HTML bölümleriyle AYNI katalog servislerinden okur; teklif usulü modülde tutar bu yoldan da çıkmaz.
 */
final class CatalogMarkdown
{
    use ReadsBlockData;

    public function __construct(
        private readonly PlanCatalog $plans,
        private readonly ModuleCatalog $modules,
        private readonly FeatureMatrix $matrix,
        private readonly SectionKit $kit,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function planCards(array $data, SiteContext $context): string
    {
        $plans = $this->plans->chosen($context, $this->texts($data, 'plan_codes'));

        return $plans === [] ? '' : MarkdownText::join([
            $this->title($data, 'site_catalog.plan_cards.title', $context),
            $this->text($data, 'intro'),
            ...array_map(fn (PlanOffer $plan): string => $this->plan($plan, $context->locale), $plans),
            $this->kit->noteOnce($context),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public function pricingTable(array $data, SiteContext $context): string
    {
        $plans = $this->plans->offers($context);

        return $plans === [] ? '' : MarkdownText::join([
            $this->title($data, 'site_catalog.pricing_table.title', $context),
            $this->text($data, 'intro'),
            ...array_map(fn (PlanOffer $plan): string => $this->plan($plan, $context->locale), $plans),
            MarkdownText::join([$this->text($data, 'footnote'), $this->kit->noteOnce($context)], ' '),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public function compareTable(array $data, SiteContext $context): string
    {
        $matrix = $this->matrix->build($context);

        if ($matrix === null) {
            return '';
        }

        $locale = $context->locale;
        $header = ['', ...array_map(fn (PlanOffer $plan): string => $plan->name, $matrix->plans)];
        $prices = ['', ...array_map(fn (PlanOffer $plan): string => $plan->price === null
            ? (string) __('site_catalog.price.on_request', [], $locale)
            : trim($plan->price.' '.$plan->period), $matrix->plans)];
        $parts = [$this->title($data, 'site_catalog.compare.title', $context), $this->text($data, 'intro')];

        foreach ($matrix->groups as $group) {
            $rows = array_map(fn (array $row): array => [
                MarkdownText::join([$row['label'], $row['hint'] === null ? null : '('.$row['hint'].')'], ' '),
                ...array_map(fn (bool|string $value): string => match ($value) {
                    true => (string) __('ds_sections_b.pricing_included', [], $locale),
                    false => (string) __('ds_sections_b.pricing_not_included', [], $locale),
                    default => $value,
                }, $row['values']),
            ], $group['rows']);

            $parts[] = MarkdownText::heading(3, $group['title']);
            $parts[] = MarkdownText::table($header, [$prices, ...$rows]);
        }

        return MarkdownText::join([...$parts, $this->kit->noteOnce($context)]);
    }

    /** @param  array<string, mixed>  $data */
    public function moduleGrid(array $data, SiteContext $context): string
    {
        $modules = $this->modules->chosen($context, $this->texts($data, 'module_keys'));
        $showPrices = (bool) ($data['show_prices'] ?? false);

        return $modules === [] ? '' : MarkdownText::join([
            $this->title($data, 'site_catalog.module_grid.title', $context),
            $this->text($data, 'intro'),
            MarkdownText::list(array_map(fn (ModuleOffer $module): string => MarkdownText::join([
                MarkdownText::link($module->name, $module->profileHref).' ('.$this->modules->label($module, $showPrices, $context->locale).')',
                $module->description,
            ], ': '), $modules)),
        ]);
    }

    /**
     * Profil sayfasının veri bölümü (`CatalogProfilePresenter` çıktısı): fiyat, öne çıkan özellikler, dahil modüller ya da
     * modülü içeren planlar ve çağrı bağlantısı.
     *
     * @param  array<string, mixed>  $data
     */
    public function profile(array $data, string $locale): string
    {
        $plan = $data['plan'];
        $module = $data['module'];
        $price = $plan instanceof PlanOffer
            ? [$this->price($plan->price, $plan->period, $locale), $plan->priceNote($locale), $this->included($plan, $locale)]
            : [
                $module->price === null ? null : $this->price($module->price, $module->period, $locale),
                MarkdownText::join([(string) __('site_catalog.module.status.'.$module->status, [], $locale), $data['annual']?->note], ' · '),
            ];

        return MarkdownText::join([
            MarkdownText::heading(2, (string) __('site_catalog.profile.summary_label', [], $locale)),
            ...$price,
            $data['features'] === [] ? null : MarkdownText::heading(2, (string) __('site_catalog.profile.features', [], $locale)),
            ...array_map(fn (array $feature): string => MarkdownText::join([MarkdownText::heading(3, $feature['title']), $feature['text']]), $data['features']),
            $data['plans'] === [] ? null : MarkdownText::heading(2, (string) __('site_catalog.module.included_in', [], $locale)),
            MarkdownText::list(array_map(fn (PlanOffer $offer): string => MarkdownText::join([MarkdownText::link($offer->name, $offer->profileHref), $offer->price === null ? null : trim($offer->price.' '.$offer->period)], ': '), $data['plans'])),
            MarkdownText::link($data['cta']->label, $data['cta']->href),
        ]);
    }

    /** Tek plan: ad, fiyat (ya da teklif), not, dahil olanlar ve çağrı bağlantısı. */
    public function plan(PlanOffer $plan, string $locale): string
    {
        return MarkdownText::join([
            MarkdownText::heading(3, $plan->name),
            $plan->description,
            $this->price($plan->price, $plan->period, $locale),
            $plan->priceNote($locale),
            $this->included($plan, $locale),
            MarkdownText::link($plan->cta->label, $plan->cta->href),
        ]);
    }

    /** Tutar ve dönem; tutar yoksa teklif metni. */
    public function price(?string $price, ?string $period, string $locale): string
    {
        return '**'.($price === null ? (string) __('site_catalog.price.on_request', [], $locale) : trim($price.' '.$period)).'**';
    }

    /** Her lisansa dahil temel özellikler ve plana dahil ek modüller. */
    public function included(PlanOffer $plan, string $locale): string
    {
        return MarkdownText::join([
            __('site_catalog.plan.core_label', [], $locale).':',
            MarkdownText::list(array_values((array) trans('site_catalog.plan.core', [], $locale))),
            $plan->modules === [] ? null : __('site_catalog.plan.includes', [], $locale).':',
            MarkdownText::list(array_map(fn (array $module): string => MarkdownText::link($module['name'], $module['href']), $plan->modules)),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function title(array $data, string $fallbackKey, SiteContext $context): string
    {
        return MarkdownText::heading(2, $this->kit->heading($this->text($data, 'title'), $fallbackKey, $context));
    }
}
