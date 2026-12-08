<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Enums\BillingPeriod;
use App\Site\Catalog\Data\AnnualSaving;
use App\Site\Rendering\SiteContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use NumberFormatter;

/**
 * Bir plan ya da modülün aynı para birimindeki aylık ve yıllık saklı fiyatından yıllık ödemenin değeri (`brick/math`).
 * Yalnız iki fiyat da varsa, ziyaretçi yıllık döneme ulaşabiliyorsa (seçili dönem yıllık ya da dönem seçicisi açık) ve
 * on iki aylık toplam ile yıllık fiyat arasındaki fark para biriminin en küçük biriminde pozitifse üretilir.
 */
final class AnnualPricing
{
    private const MONTHS = 12;

    public function __construct(
        private readonly PriceSelector $selector,
        private readonly PriceBook $prices,
        private readonly PriceFormatter $formatter,
    ) {}

    public function for(SiteContext $context, ItemKind $kind, int $id): ?AnnualSaving
    {
        $selection = $this->selector->for($context);
        $yearlyShown = $selection->period === BillingPeriod::Yearly;

        if (! in_array(BillingPeriod::Yearly, $selection->periods, true) || ! ($yearlyShown || $selection->periodSwitcher)) {
            return null;
        }

        $key = PriceBook::key($kind, $id);
        $monthly = $this->prices->unitPrices($selection->currency, BillingPeriod::Monthly)[$key] ?? null;
        $yearly = $this->prices->unitPrices($selection->currency, BillingPeriod::Yearly)[$key] ?? null;

        if ($monthly === null || $yearly === null) {
            return null;
        }

        $digits = $this->digits($selection->currency, $context->locale);
        $twelve = BigDecimal::of($monthly)->multipliedBy(self::MONTHS);
        $saving = $twelve->minus($yearly)->toScale($digits, RoundingMode::Down);

        if (! $saving->isPositive()) {
            return null;
        }

        $amount = $this->formatter->amount((string) $saving, $selection->currency, $context->locale);
        $equivalent = $this->formatter->amount((string) BigDecimal::of($yearly)->dividedBy(self::MONTHS, $digits, RoundingMode::Up), $selection->currency, $context->locale);

        return new AnnualSaving(
            saving: $amount,
            monthlyEquivalent: $equivalent,
            percent: $saving->multipliedBy(100)->dividedBy($twelve, 0, RoundingMode::Down)->toInt(),
            note: (string) __('site_catalog.annual.'.($yearlyShown ? 'selected' : 'offer'), ['monthly' => $equivalent, 'saving' => $amount], $context->locale),
        );
    }

    /** Para biriminin ondalık basamağı (gösterimle aynı kaynak). */
    private function digits(string $currency, string $locale): int
    {
        $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $currency);

        return (int) $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);
    }
}
