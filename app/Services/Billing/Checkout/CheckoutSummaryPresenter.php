<?php

namespace App\Services\Billing\Checkout;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\TaxTreatment;
use App\Models\Billing\Order;
use App\Services\Billing\Pricing\Quote;
use App\Support\Money;
use NumberFormatter;

/**
 * Teklifi (ödeme formu özeti) ve siparişi (ödeme bağlantısı, sonuç sayfaları) aynı `CheckoutSummary` biçimine çevirir; iki
 * yüzey tek ortak özet bileşenini kullanır. Tutar hesabı burada yapılmaz: teklif ve sipariş alanları olduğu gibi biçimlenir,
 * yalnız satır gösterimi için indirim öncesi tutar `MoneyCalculator` ile (brick/math) toplanır.
 */
final class CheckoutSummaryPresenter
{
    public function __construct(private readonly MoneyCalculator $money) {}

    public function fromQuote(Quote $quote, string $locale): CheckoutSummary
    {
        $lines = array_map(fn ($line): array => [
            'label' => $line->description,
            'period' => $line->billingPeriod->getLabel(),
            'amount' => $this->format($line->grossAmount, $quote->currency, $locale),
        ], $quote->lines);

        return new CheckoutSummary(
            $lines,
            $this->rows($quote->currency, $locale, $quote->subtotal, $quote->discountTotal, $quote->taxTotal, $quote->tax->rate, $quote->tax->treatment, $quote->coupon?->code),
            $this->format($quote->total, $quote->currency, $locale),
            $quote->total,
            $quote->tax->noteKey === null ? null : __($quote->tax->noteKey),
        );
    }

    public function fromOrder(Order $order, string $locale): CheckoutSummary
    {
        $currency = $order->currency->value;
        $order->loadMissing(['items', 'coupon']);

        $lines = $order->items->map(fn ($item): array => [
            'label' => (string) $item->description,
            'period' => $item->billing_period->getLabel(),
            'amount' => $this->format($this->money->add((string) $item->net_amount, (string) $item->discount_amount), $currency, $locale),
        ])->all();

        return new CheckoutSummary(
            $lines,
            $this->rows($currency, $locale, (string) $order->subtotal, (string) $order->discount_total, (string) $order->tax_total, (string) $order->tax_rate, $order->tax_treatment, $order->coupon?->code),
            $this->format((string) $order->total, $currency, $locale),
            (string) $order->total,
            filled($order->tax_note_key) ? __((string) $order->tax_note_key) : null,
        );
    }

    /**
     * Ara toplam yalnız indirim ya da vergi satırı varsa gösterilir (aksi halde kalemler zaten toplamdır).
     *
     * @return list<array{label: string, value: string, kind: string}>
     */
    private function rows(string $currency, string $locale, string $subtotal, string $discount, string $tax, string $rate, ?TaxTreatment $treatment, ?string $couponCode): array
    {
        $rows = [];
        $hasDiscount = $this->money->isPositive($discount);
        $showsTax = $treatment !== null;

        if ($hasDiscount || $showsTax) {
            $rows[] = ['label' => __('site_checkout.summary.subtotal'), 'value' => $this->format($subtotal, $currency, $locale), 'kind' => 'subtotal'];
        }

        if ($hasDiscount) {
            $rows[] = [
                'label' => filled($couponCode) ? __('site_checkout.summary.discount_coupon', ['code' => $couponCode]) : __('site_checkout.summary.discount'),
                'value' => '-'.$this->format($discount, $currency, $locale),
                'kind' => 'discount',
            ];
        }

        if ($showsTax) {
            $rows[] = [
                'label' => in_array($treatment, [TaxTreatment::DomesticVat, TaxTreatment::OssDestination], true)
                    ? __('site_checkout.summary.tax', ['rate' => $this->rate($rate, $locale)])
                    : $treatment->getLabel(),
                'value' => $this->format($tax, $currency, $locale),
                'kind' => 'tax',
            ];
        }

        return $rows;
    }

    private function format(string $amount, string $currency, string $locale): string
    {
        return (new Money($amount, $currency))->format($locale);
    }

    /** Vergi oranını sondaki sıfırlar atılmış ve dilin ondalık ayracıyla yazar (`20.0000` -> `20`, `7.5000` -> `7,5`). */
    private function rate(string $rate, string $locale): string
    {
        $trimmed = str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;
        $separator = (new NumberFormatter($locale, NumberFormatter::DECIMAL))->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        return str_replace('.', $separator, $trimmed);
    }
}
