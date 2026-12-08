<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Rendering\SiteContext;
use App\Support\Seo\JsonLd\Builders\ProductBuilder;
use App\Support\Seo\SiteIdentity;

/**
 * Plan ve modül için Product/Offer yapısal verisi. Ad, açıklama, fiyat, para birimi ve dönem katalogdan, kullanılabilirlik
 * "satın alınabilir" bayrağından gelir: satın alınabilir kalem `InStock` teklifleri taşır; teklif usulü (satın alınamaz) kalem
 * fiyat teklifi YAYIMLAMAZ (uydurma stok/fiyat bilgisi yazılmaz).
 *
 * Teklifler sorgudan bağımsızdır: dilin varsayılan para biriminde, o para biriminde fiyatı olan her dönem için bir teklif.
 * Böylece `?currency=` değişimi yapısal veriyi oynatmaz; kanonik adres tek bir yapısal veri belgesi taşır.
 */
final class CatalogJsonLd
{
    public function __construct(
        private readonly SiteIdentity $identity,
        private readonly PriceSelector $selector,
        private readonly PriceBook $prices,
        private readonly PageMemo $memo,
    ) {}

    /**
     * Bir plan ya da modülün ürün düğümü.
     *
     * @return array<string, mixed>
     */
    public function product(SiteContext $context, ItemKind $kind, int $id, bool $purchasable, string $name, ?string $description, string $url): array
    {
        $offers = $purchasable ? $this->offerPrices($context, $kind, $id) : [];

        return (new ProductBuilder($this->identity, $url, $name, $description, $offers))->build();
    }

    /**
     * Fiyat sayfasındaki plan düğümleri; her biri sayfa içi bölüm çapasına (`#plan-...`) bağlanır. Teklifi olmayan
     * (satın alınamaz ya da fiyatsız) plan düğüm üretmez: teklifsiz ürün düğümü fiyat sayfasına bilgi katmaz.
     *
     * @param  list<PlanOffer>  $plans
     * @return list<array<string, mixed>>
     */
    public function plans(SiteContext $context, array $plans, string $pageUrl): array
    {
        $nodes = array_map(
            fn (PlanOffer $plan): array => $this->product($context, ItemKind::Plan, $plan->id, $plan->purchasable, $plan->name, $plan->description, $pageUrl.'#'.$plan->anchor),
            $plans,
        );

        return array_values(array_filter($nodes, fn (array $node): bool => ($node['offers'] ?? []) !== []));
    }

    /**
     * @return list<array{amount: string, currency: string, period: string}>
     */
    private function offerPrices(SiteContext $context, ItemKind $kind, int $id): array
    {
        $default = $this->memo->remember($context, 'default-selection', fn (): PriceSelection => $this->selector->defaultFor($context->locale));
        $offers = [];

        foreach ($default->periods as $period) {
            $amount = $this->prices->unitPrices($default->currency, $period)[PriceBook::key($kind, $id)] ?? null;

            if ($amount !== null) {
                $offers[] = ['amount' => $amount, 'currency' => $default->currency, 'period' => $period->value];
            }
        }

        return $offers;
    }
}
