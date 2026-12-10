<?php

namespace App\Services\Billing\Checkout;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Billing\Gateways\GatewayRouter;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Ödeme sayfasında satılabilir katalog: yalnız etkin ve satın alınabilir planlar/modüller, yalnız ödeme sürücüsü
 * olan para birimleri. Fiyatlar burada hesaplanmaz; yalnız hangi seçimlerin sunulabileceği belirlenir.
 */
final class CheckoutCatalog
{
    public function __construct(private readonly GatewayRouter $gateways) {}

    /** @return Collection<int, Plan> */
    public function plans(): Collection
    {
        return Plan::query()
            ->where('is_active', true)
            ->where('is_purchasable', true)
            ->with(['prices', 'modules'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Seçili plana ek olarak satılabilen modüller (plana zaten dahil olanlar hariç).
     *
     * @return Collection<int, Module>
     */
    public function addons(?Plan $plan): Collection
    {
        $included = $plan === null ? [] : $plan->modules->pluck('id')->all();

        return Module::query()
            ->where('is_active', true)
            ->where('is_purchasable', true)
            ->whereNotIn('id', $included)
            ->with('prices')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function plan(string $code): ?Plan
    {
        return $this->plans()->firstWhere('code', $code);
    }

    /**
     * Ödeme sürücüsü bulunan para birimleri.
     *
     * @return list<string>
     */
    public function currencies(): array
    {
        $available = [];

        foreach (Currency::cases() as $currency) {
            try {
                $this->gateways->keyForCurrency($currency->value);
                $available[] = $currency->value;
            } catch (LogicException) {
                // Bu para biriminde tahsilat kapalıdır.
            }
        }

        return $available;
    }

    /**
     * Planın seçilen para biriminde fiyatı olan dönemleri.
     *
     * @return list<BillingPeriod>
     */
    public function periods(Plan $plan, string $currency): array
    {
        return $plan->prices
            ->filter(fn ($price): bool => $price->currency->value === $currency)
            ->map(fn ($price): BillingPeriod => $price->billing_period)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Planın fiyatı olan ve ödeme sürücüsü bulunan para birimleri.
     *
     * @return list<string>
     */
    public function currenciesFor(Plan $plan): array
    {
        return array_values(array_filter(
            $this->currencies(),
            fn (string $currency): bool => $this->periods($plan, $currency) !== [],
        ));
    }

    /**
     * Alıcı ülkesine göre önerilen para birimi: yurt içi alıcıya `billing.domestic_currency`, diğerlerine
     * `billing.reporting_currency` (sunulabiliyorsa; değilse ilk sunulan birim).
     *
     * @param  list<string>  $available
     */
    public function suggestedCurrency(?string $country, array $available): ?string
    {
        $domestic = strtoupper((string) $country) === strtoupper((string) config('billing.seller_country'));
        $preferred = strtoupper((string) config($domestic ? 'billing.domestic_currency' : 'billing.reporting_currency'));

        return in_array($preferred, $available, true) ? $preferred : ($available[0] ?? null);
    }
}
