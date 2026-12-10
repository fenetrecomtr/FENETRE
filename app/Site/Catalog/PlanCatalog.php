<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Enums\Cms\CatalogSubject;
use App\Models\Module;
use App\Models\Plan;
use App\Site\Catalog\Data\Cta;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Str;

/**
 * Sitede gösterilen planlar: etkin planlar, dahil modülleri, seçili para birimi/dönemdeki fiyatları ve çağrı düğmeleri.
 * Katalog yalnız OKUNUR. Sorgu sayısı plan sayısından bağımsızdır (eager yükleme + toplu profil/fiyat çözümü) ve
 * sayfa başına bir kez hesaplanır.
 */
final class PlanCatalog
{
    public function __construct(
        private readonly PriceSelector $selector,
        private readonly PriceBook $prices,
        private readonly PriceFormatter $formatter,
        private readonly CatalogLinks $links,
        private readonly PageMemo $memo,
        private readonly AnnualPricing $annual,
    ) {}

    /** @return list<PlanOffer> Katalog sırasıyla etkin planlar. */
    public function offers(SiteContext $context): array
    {
        return $this->memo->remember($context, 'plan-offers', fn (): array => $this->build($context));
    }

    /**
     * Plan kartlarının planları: kodlar verildiyse yalnız onlar, verilen sırayla; verilmediyse öne çıkanlar, o da yoksa tümü.
     *
     * @param  list<string>  $codes
     * @return list<PlanOffer>
     */
    public function chosen(SiteContext $context, array $codes): array
    {
        $all = $this->offers($context);

        if ($codes !== []) {
            $byCode = [];

            foreach ($all as $plan) {
                $byCode[$plan->code] = $plan;
            }

            $picked = array_values(array_filter(array_map(fn (string $code): ?PlanOffer => $byCode[$code] ?? null, array_unique($codes))));

            // Seçimdeki hiçbir kod bilinmiyorsa (yazım hatası, kaldırılmış plan) blok sessizce kaybolmaz: öne çıkanlara düşülür.
            if ($picked !== []) {
                return $picked;
            }
        }

        $featured = array_values(array_filter($all, fn (PlanOffer $plan): bool => $plan->featured));

        return $featured !== [] ? $featured : $all;
    }

    /** Planlar arasındaki en yüksek yıllık tasarruf yüzdesi (dönem seçeneğinde yazılır); yoksa null. */
    public function bestAnnualPercent(SiteContext $context): ?int
    {
        $percents = array_filter(array_map(fn (PlanOffer $plan): int => $plan->annual->percent ?? 0, $this->offers($context)));

        return $percents === [] ? null : max($percents);
    }

    /** Plan profiline ait plan (profil sayfası için); etkin değilse null. */
    public function find(SiteContext $context, int $planId): ?PlanOffer
    {
        foreach ($this->offers($context) as $offer) {
            if ($offer->id === $planId) {
                return $offer;
            }
        }

        return null;
    }

    /** @return list<PlanOffer> */
    private function build(SiteContext $context): array
    {
        $locale = $context->locale;
        $selection = $this->selector->for($context);
        $unitPrices = $this->prices->unitPrices($selection->currency, $selection->period);
        $planPaths = $this->links->profilePaths($context, CatalogSubject::Plan);
        $modulePaths = $this->links->profilePaths($context, CatalogSubject::Module);

        $plans = Plan::query()
            ->where('is_active', true)
            ->with(['modules' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $offers = [];

        foreach ($plans as $plan) {
            $amount = $unitPrices[PriceBook::key(ItemKind::Plan, $plan->id)] ?? null;
            $priced = $amount !== null;

            $offers[] = new PlanOffer(
                id: $plan->id,
                code: $plan->code,
                anchor: 'plan-'.Str::slug($plan->code),
                name: $this->text($plan, 'name', $locale),
                description: $this->text($plan, 'description', $locale) ?: null,
                featured: $plan->is_featured,
                purchasable: $plan->is_purchasable,
                trialDays: $plan->trial_days,
                amount: $amount,
                price: $priced ? $this->formatter->amount($amount, $selection->currency, $locale) : null,
                period: $priced ? $this->formatter->period($selection->period, $locale) : null,
                profileHref: $planPaths[$plan->id] ?? null,
                moduleIds: array_values($plan->modules->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()),
                modules: array_values($plan->modules->map(fn (Module $module): array => ['name' => $this->text($module, 'name', $locale), 'href' => $modulePaths[$module->id] ?? null])->all()),
                cta: $this->cta($context, $plan, $priced, $selection),
                annual: $priced ? $this->annual->for($context, ItemKind::Plan, $plan->id) : null,
            );
        }

        return $offers;
    }

    /**
     * Satın alma yalnız satın alınabilir ve seçimde fiyatı olan planda açılır; aksi halde (teklif usulü planlar,
     * fiyatı olmayan para birimi/dönem) iletişim sayfasına gidilir. Birincil düğme yalnız önerilen planındır.
     */
    private function cta(SiteContext $context, Plan $plan, bool $priced, PriceSelection $selection): Cta
    {
        if ($plan->is_purchasable && $priced) {
            return new Cta(__('site_catalog.plan.buy', [], $context->locale), $this->links->checkout($plan->code, $selection, $context->locale), primary: $plan->is_featured);
        }

        return new Cta(__('site_catalog.plan.contact', [], $context->locale), $this->links->contact($context), primary: $plan->is_featured);
    }

    /** Çok dilli alanın dildeki değeri (yoksa yedek dil). */
    private function text(Plan|Module $model, string $attribute, string $locale): string
    {
        return trim((string) $model->getTranslation($attribute, $locale, true));
    }
}
