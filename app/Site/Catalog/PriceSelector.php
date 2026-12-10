<?php

namespace App\Site\Catalog;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Site\Rendering\SiteContext;
use App\Site\Settings\SiteSettings;

/**
 * Sorgu parametrelerinden fiyat seçimini çözer. Dil başına varsayılan para birimi `SiteSettings.currency_by_locale`
 * ayarındandır; `?currency=` ve `?period=` yalnız panelde ilgili seçici açıksa ve değer planlarda gerçekten fiyatlanmışsa
 * uygulanır. Geçersiz, dizi ya da bilinmeyen değerler sessizce yok sayılır (varsayılana düşer).
 */
final class PriceSelector
{
    /** Sayfada seçilebilen dönemler (tek seferlik fiyat dönem seçicisine girmez). */
    private const PERIODS = [BillingPeriod::Monthly, BillingPeriod::Yearly];

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly PageMemo $memo,
    ) {}

    /** İstek sorgusunu da dikkate alan seçim; sayfa başına bir kez hesaplanır. */
    public function for(SiteContext $context): PriceSelection
    {
        return $this->memo->remember($context, 'price-selection', function () use ($context): PriceSelection {
            $default = $this->defaultSelection($context);

            return new PriceSelection(
                currency: $default->currencySwitcher ? $this->queried($context->query['currency'] ?? null, $default->currencies) ?? $default->currency : $default->currency,
                period: $default->periodSwitcher ? $this->queriedPeriod($context->query['period'] ?? null, $default->periods) ?? $default->period : $default->period,
                currencies: $default->currencies,
                periods: $default->periods,
                currencySwitcher: $default->currencySwitcher,
                periodSwitcher: $default->periodSwitcher,
            );
        });
    }

    /** Sorgudan bağımsız varsayılan seçim; sayfa başına bir kez hesaplanır (yapısal veri ve SEO değişkenleri paylaşır). */
    public function defaultSelection(SiteContext $context): PriceSelection
    {
        return $this->memo->remember($context, 'default-selection', fn (): PriceSelection => $this->defaultFor($context->locale));
    }

    /** Sorgudan bağımsız varsayılan seçim (yapısal veri ve ayar önizlemeleri için sabit kalır). */
    public function defaultFor(string $locale): PriceSelection
    {
        [$currencies, $periods] = $this->available();

        $configured = strtoupper(trim((string) ($this->settings->currency_by_locale[$locale] ?? $this->settings->currency_by_locale[(string) config('locales.default')] ?? '')));
        $currency = in_array($configured, $currencies, true) || $currencies === [] ? $configured : $currencies[0];

        return new PriceSelection(
            currency: $currency,
            period: in_array(BillingPeriod::Monthly, $periods, true) || $periods === [] ? BillingPeriod::Monthly : $periods[0],
            currencies: $currencies,
            periods: $periods,
            currencySwitcher: $this->settings->show_currency_switcher,
            periodSwitcher: $this->settings->show_period_switcher,
        );
    }

    /**
     * Etkin planların fiyat satırlarındaki para birimleri ve dönemler (katalog sırasıyla).
     *
     * @return array{0: list<string>, 1: list<BillingPeriod>}
     */
    private function available(): array
    {
        $rows = PlanPrice::query()
            ->whereIn('plan_id', Plan::query()->select('id')->where('is_active', true))
            ->toBase()
            ->distinct()
            ->get(['currency', 'billing_period']);

        $currencies = array_values(array_filter(
            array_map(fn (Currency $currency): string => $currency->value, Currency::cases()),
            fn (string $code): bool => $rows->contains('currency', $code),
        ));

        $periods = array_values(array_filter(
            self::PERIODS,
            fn (BillingPeriod $period): bool => $rows->contains('billing_period', $period->value),
        ));

        return [$currencies, $periods];
    }

    /** @param  list<string>  $allowed */
    private function queried(mixed $value, array $allowed): ?string
    {
        $code = is_string($value) ? strtoupper(trim($value)) : null;

        return $code !== null && in_array($code, $allowed, true) ? $code : null;
    }

    /** @param  list<BillingPeriod>  $allowed */
    private function queriedPeriod(mixed $value, array $allowed): ?BillingPeriod
    {
        $period = is_string($value) ? BillingPeriod::tryFrom(strtolower(trim($value))) : null;

        return $period !== null && in_array($period, $allowed, true) ? $period : null;
    }
}
