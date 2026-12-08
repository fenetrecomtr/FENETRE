<?php

namespace App\Services\Billing\Checkout;

use App\Enums\BillingPeriod;
use App\Models\Module;
use App\Models\Plan;
use Illuminate\Support\Collection;

/**
 * Ödeme formunun çizim verisi: sunulabilir seçenekler (plan, ek modül, para birimi, dönem), geçerli seçim, alıcı
 * değerleri ve sunucuda hesaplanmış özet. `CheckoutFormBuilder` üretir; görünüm yalnız okur.
 */
final readonly class CheckoutForm
{
    /**
     * @param  Collection<int, Plan>  $plans
     * @param  Collection<int, Module>  $addons
     * @param  list<string>  $chosenKeys  İşaretli ek modül anahtarları
     * @param  list<string>  $currencies
     * @param  list<BillingPeriod>  $periods
     * @param  array<string, string>  $countries  Ülke kodu => yerelleştirilmiş ad
     * @param  array<string, string>  $values  Alıcı alanlarının değerleri (ad, e-posta, vergi no, adres, kupon ...)
     */
    public function __construct(
        public string $locale,
        public Collection $plans,
        public ?Plan $plan,
        public Collection $addons,
        public array $chosenKeys,
        public array $currencies,
        public ?string $currency,
        public array $periods,
        public ?BillingPeriod $period,
        public ?CheckoutSelection $selection,
        public string $country,
        public array $countries,
        public InvoiceKind $kind,
        public array $values,
        public ?CheckoutPreview $preview,
    ) {}

    /** Seçim özetlenebilir mi? (satılabilir plan, para birimi ve dönem var) */
    public function hasOffer(): bool
    {
        return $this->selection !== null;
    }

    /** Yeni sipariş verilebilir mi? */
    public function canPlace(): bool
    {
        return $this->preview?->canPlace() === true;
    }
}
