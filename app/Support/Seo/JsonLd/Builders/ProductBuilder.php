<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\SiteIdentity;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Plan/modül ürünü ve fiyat teklifleri. Tutarlar brick/math ile iki ondalıklı metin olarak yazılır (float yok).
 * Yorum/puan verisi uydurulmaz: yalnızca gerçek fiyatlar yayımlanır.
 */
final class ProductBuilder implements JsonLdBuilder
{
    private const PERIOD_UNIT_CODES = ['monthly' => 'MON', 'yearly' => 'ANN'];

    /** @param  list<array{amount: string, currency: string, period: string}>  $prices */
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly string $pageUrl,
        private readonly string $name,
        private readonly ?string $description,
        private readonly array $prices,
        private readonly ?string $image = null,
        private readonly string $type = 'Product',
    ) {}

    public function build(): array
    {
        $offers = array_map(fn (array $price): array => $this->offer($price), $this->prices);

        return [
            '@type' => $this->type,
            // Adres zaten bir bölüm çapası taşıyorsa (`#plan-...`) ikinci bir `#` eklenmez; geçerli IRI korunur.
            '@id' => str_contains($this->pageUrl, '#') ? $this->pageUrl : $this->pageUrl.'#product',
            'name' => $this->name,
            'description' => $this->description,
            'url' => $this->pageUrl,
            'image' => $this->image,
            'brand' => ['@type' => 'Brand', 'name' => $this->site->brand()],
            'offers' => count($offers) === 1 ? $offers[0] : $offers,
        ];
    }

    /**
     * @param  array{amount: string, currency: string, period: string}  $price
     * @return array<string, mixed>
     */
    private function offer(array $price): array
    {
        $unit = self::PERIOD_UNIT_CODES[$price['period']] ?? null;

        return [
            '@type' => 'Offer',
            'price' => (string) BigDecimal::of($price['amount'])->toScale(2, RoundingMode::HalfUp),
            'priceCurrency' => $price['currency'],
            'availability' => 'https://schema.org/InStock',
            'url' => $this->pageUrl,
            'priceSpecification' => $unit ? [
                '@type' => 'UnitPriceSpecification',
                'price' => (string) BigDecimal::of($price['amount'])->toScale(2, RoundingMode::HalfUp),
                'priceCurrency' => $price['currency'],
                'billingDuration' => 1,
                'unitCode' => $unit,
            ] : null,
        ];
    }
}
