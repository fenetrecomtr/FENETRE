<?php

namespace App\Site\Catalog;

use App\Enums\BillingPeriod;

/**
 * Sayfada gösterilecek para birimi ve dönem seçimi ile seçilebilecek değerler.
 * Seçim sorgudan (`?currency=EUR&period=yearly`) gelir ve yalnız `$currencies`/`$periods` içindeki değerler kabul edilir.
 */
final readonly class PriceSelection
{
    /**
     * @param  string  $currency  Seçili para birimi (ISO 4217).
     * @param  list<string>  $currencies  Planlarda fiyatı bulunan para birimleri.
     * @param  list<BillingPeriod>  $periods  Planlarda fiyatı bulunan dönemler (aylık/yıllık).
     * @param  bool  $currencySwitcher  Para birimi seçicisi panelden açık mı?
     * @param  bool  $periodSwitcher  Dönem seçicisi panelden açık mı?
     */
    public function __construct(
        public string $currency,
        public BillingPeriod $period,
        public array $currencies,
        public array $periods,
        public bool $currencySwitcher,
        public bool $periodSwitcher,
    ) {}

    /** Seçicilerden biri görünür olacak mı? (Seçenek yoksa ya da tek seçenek varsa seçici anlamsızdır.) */
    public function hasControls(): bool
    {
        return $this->showsCurrencies() || $this->showsPeriods();
    }

    public function showsCurrencies(): bool
    {
        return $this->currencySwitcher && count($this->currencies) > 1;
    }

    public function showsPeriods(): bool
    {
        return $this->periodSwitcher && count($this->periods) > 1;
    }
}
