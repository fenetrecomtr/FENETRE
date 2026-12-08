<?php

namespace App\Site\Catalog;

use App\Enums\BillingPeriod;
use App\Support\Money;

/**
 * Fiyat metinleri: tutar dilin yerel para biçiminde (ondalık ayraç, binlik ayraç, simge yeri) yazılır; dönem eki ve
 * "fiyat için iletişime geçin" metni dil dosyasındandır. Tutar metni brick/math ile yuvarlanır (`Money`), float kullanılmaz.
 */
final class PriceFormatter
{
    /** Tutarı verilen dilin para biçiminde yazar (örn. `49,00 €`, `$49.00`). */
    public function amount(string $amount, string $currency, string $locale): string
    {
        return (new Money($amount, $currency))->format($locale);
    }

    /** Dönem eki (`/ ay`, `/ yıl`); tek seferlik fiyatta ek yoktur. */
    public function period(BillingPeriod $period, string $locale): string
    {
        return $period === BillingPeriod::OneTime ? '' : __('site_catalog.price.per.'.$period->value, [], $locale);
    }
}
