<?php

namespace App\Site\Catalog;

use App\Enums\Cms\FeatureValueKind;
use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\FeatureRowPlan;
use App\Models\Plan;
use App\Site\Catalog\Data\CompareMatrix;
use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Rendering\SiteContext;

/**
 * Karşılaştırma matrisi: etkin planlar sütun, etkin özellik grupları/satırları satırdır.
 *
 * İlk grup her lisansa dahil çekirdektir (plan kartlarıyla aynı metin: `site_catalog.plan.core`); veritabanında
 * tutulmaz, her planda dahildir ve panel satırı olmayan matriste tek başına gösterilmez. Panelde aynı adla yazılmış
 * bir satır varsa çekirdek satırı yinelenmez.
 *
 * Hücre değeri panelden gelir: bir modüle bağlı satırda değer katalogdaki plan-modül ilişkisinden türer (dahil/değil),
 * Modül planda dahil değilse ama ayrıca satın alınabiliyorsa hücre "Ek Modül" yazar (teklif usulü modülde "dahil
 * değil" kalır). Bağsız satırda planın hücresi Evet/Hayır/Metin'dir; hücresi girilmemiş plan "dahil değil" sayılır. Metin değerleri
 * dil başına tutulur, dilde yoksa ana dile düşer. Satırsız matris anlamsızdır: o durumda null döner.
 */
final class FeatureMatrix
{
    public function __construct(
        private readonly PlanCatalog $plans,
        private readonly PageMemo $memo,
        private readonly ModuleCatalog $modules,
    ) {}

    public function build(SiteContext $context): ?CompareMatrix
    {
        return $this->memo->remember($context, 'compare-matrix', fn (): ?CompareMatrix => $this->resolve($context));
    }

    /** Matris çizilecek veri var mı (etkin plan ve etkin grupta etkin satır)? Dizinlenme ve site haritası kararı buradadır. */
    public function hasData(): bool
    {
        return Plan::query()->where('is_active', true)->exists()
            && FeatureRow::query()->where('is_active', true)->whereHas('group', fn ($query) => $query->where('is_active', true))->exists();
    }

    private function resolve(SiteContext $context): ?CompareMatrix
    {
        $plans = $this->plans->offers($context);

        if ($plans === []) {
            return null;
        }

        $groups = [];

        foreach ($this->groups() as $group) {
            $rows = [];

            foreach ($group->rows as $row) {
                $rows[] = [
                    'label' => trim((string) $row->getTranslation('label', $context->locale, true)),
                    'hint' => trim((string) $row->getTranslation('hint', $context->locale, true)) ?: null,
                    'values' => array_map(fn (PlanOffer $plan): bool|string => $this->value($row, $plan, $context), $plans),
                ];
            }

            if ($rows !== []) {
                $groups[] = ['title' => trim((string) $group->getTranslation('name', $context->locale, true)), 'rows' => $rows];
            }
        }

        if ($groups === []) {
            return null;
        }

        $core = $this->coreGroup($plans, $groups, $context->locale);

        return new CompareMatrix($plans, $core === null ? $groups : [$core, ...$groups]);
    }

    /**
     * Her lisansa dahil çekirdek yetenekler; hepsi panel satırlarında zaten yazılıysa null.
     *
     * @param  list<PlanOffer>  $plans
     * @param  list<array{title: string, rows: list<array{label: string, hint: ?string, values: list<bool|string>}>}>  $groups
     * @return array{title: string, rows: list<array{label: string, hint: null, values: list<true>}>}|null
     */
    private function coreGroup(array $plans, array $groups, string $locale): ?array
    {
        $written = [];

        foreach ($groups as $group) {
            foreach ($group['rows'] as $row) {
                $written[mb_strtolower($row['label'])] = true;
            }
        }

        $rows = [];

        foreach ((array) trans('site_catalog.plan.core', [], $locale) as $label) {
            if (! isset($written[mb_strtolower((string) $label)])) {
                $rows[] = ['label' => (string) $label, 'hint' => null, 'values' => array_map(fn (): bool => true, $plans)];
            }
        }

        return $rows === [] ? null : ['title' => (string) __('site_catalog.plan.core_label', [], $locale), 'rows' => $rows];
    }

    /** @return iterable<FeatureGroup> Etkin gruplar, etkin satırlarıyla (satırların plan hücreleri yüklü). */
    private function groups(): iterable
    {
        return FeatureGroup::query()
            ->where('is_active', true)
            ->with(['rows' => fn ($query) => $query->where('is_active', true)->with('plans')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function value(FeatureRow $row, PlanOffer $plan, SiteContext $context): bool|string
    {
        $locale = $context->locale;

        if ($row->module_id !== null) {
            return in_array((int) $row->module_id, $plan->moduleIds, true) ?: $this->addon((int) $row->module_id, $context);
        }

        $planModel = $row->plans->firstWhere('id', $plan->id);
        $cell = $planModel instanceof Plan ? $planModel->getRelation('pivot') : null;

        if (! $cell instanceof FeatureRowPlan) {
            return false;
        }

        return match ($cell->value_kind) {
            FeatureValueKind::Yes => true,
            FeatureValueKind::No => false,
            FeatureValueKind::Text => $this->text((array) $cell->value_text, $locale) ?: false,
        };
    }

    /** Planda olmayan modülün hücresi: ayrıca satın alınabiliyorsa "Ek Modül", değilse (teklif usulü, pasif) dahil değil. */
    private function addon(int $moduleId, SiteContext $context): bool|string
    {
        $module = $this->modules->find($context, $moduleId);

        return $module !== null && $module->status !== ModuleOffer::CONTACT
            ? (string) __('site_catalog.module.addon', [], $context->locale)
            : false;
    }

    /**
     * @param  array<string, string>  $texts  Dil => metin.
     */
    private function text(array $texts, string $locale): string
    {
        return trim((string) ($texts[$locale] ?? $texts[(string) config('locales.default')] ?? ''));
    }
}
