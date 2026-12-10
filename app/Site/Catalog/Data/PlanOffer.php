<?php

namespace App\Site\Catalog\Data;

/**
 * Sitede gösterilen bir plan: katalog verisi + seçili para birimi ve dönemde hesaplanmış fiyat.
 * `amount` yuvarlanmış net birim fiyattır (dört ondalık); fiyat satırı yoksa `null` olur ve plan "teklif iste" gösterilir.
 */
final readonly class PlanOffer
{
    /**
     * @param  list<int>  $moduleIds  Plana dahil etkin modüllerin kimlikleri.
     * @param  list<array{name: string, href: ?string}>  $modules  Dahil modüller (ad + profil adresi).
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $anchor,
        public string $name,
        public ?string $description,
        public bool $featured,
        public bool $purchasable,
        public int $trialDays,
        public ?string $amount,
        public ?string $price,
        public ?string $period,
        public ?string $profileHref,
        public array $moduleIds,
        public array $modules,
        public Cta $cta,
        public ?AnnualSaving $annual = null,
    ) {}

    public function isPriced(): bool
    {
        return $this->amount !== null;
    }

    /** Fiyatın altındaki not: deneme süresi ve yıllık ödemenin değeri (ikisi de yoksa null). */
    public function priceNote(string $locale): ?string
    {
        $parts = array_filter([
            $this->trialDays > 0 ? (string) trans_choice('site_catalog.plan.trial', $this->trialDays, ['days' => $this->trialDays], $locale) : null,
            $this->annual?->note,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
