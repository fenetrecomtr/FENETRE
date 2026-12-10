<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\CancelReason;
use App\Models\Billing\Order;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Models\Plan;
use App\Services\Billing\Checkout\CheckoutCatalog;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Gateways\Data\SetupRequest;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Pricing\QuoteRequest;
use App\Services\Billing\Profiles\BillingProfileResolver;
use App\Services\Billing\Subscriptions\PlanItems;
use App\Services\Billing\Subscriptions\SubscriptionChangeRejected;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Billing\Tax\TaxBlocked;
use App\Services\Billing\Tax\TaxContext;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;
use RuntimeException;

/**
 * Portaldan müşterinin kendi aboneliği üzerindeki eylemler: dönem sonunda iptal, iptalden vazgeçme, plan değişikliği
 * ve ödeme yöntemi güncelleme. İş kuralları `SubscriptionService`'te kalır; burada yalnız eylemler müşteri diline
 * ve ret biçimine çevrilir. Çağıran, aboneliğin müşteriye ait olduğunu `PortalOverview::subscription()` ile doğrular.
 */
final class PortalSubscriptionService
{
    /** İptal notunun azami uzunluğu. */
    public const NOTE_MAX_LENGTH = 500;

    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly CheckoutCatalog $catalog,
        private readonly GatewayRouter $gateways,
        private readonly PriceQuoter $quoter,
        private readonly BillingProfileResolver $profiles,
    ) {}

    /** Dönem sonunda iptal: hizmet ödenmiş dönem sonuna dek sürer, yenileme yapılmaz. */
    public function cancelAtPeriodEnd(Subscription $subscription, ?string $note): Subscription
    {
        return $this->subscriptions->cancel($subscription, CancelReason::CustomerRequest, true, $note === null || $note === '' ? null : mb_substr($note, 0, self::NOTE_MAX_LENGTH));
    }

    /** @throws CheckoutRejected */
    public function resume(Subscription $subscription): Subscription
    {
        try {
            return $this->subscriptions->resume($subscription);
        } catch (SubscriptionChangeRejected) {
            throw new CheckoutRejected('form', 'site_customer_area.errors.cannot_resume');
        }
    }

    /**
     * Satın alınabilir plan kataloğu (fiyatları ve modülleriyle).
     *
     * @return Collection<int, Plan>
     */
    public function purchasablePlans(): Collection
    {
        return $this->catalog->plans();
    }

    /**
     * Değiştirilebilecek planlar: etkin, satın alınabilir ve aboneliğin para birimi/döneminde fiyatı olan, sonraki dönemde
     * zaten geçerli OLMAYAN planlar (planlanmış değişiklik varsa yürürlükteki plana dönüş de seçilebilir). Birden çok abonelik için
     * çağıran, kataloğu bir kez okuyup `$catalog` olarak geçer.
     *
     * @param  Collection<int, Plan>|null  $catalog
     * @return Collection<int, Plan>
     */
    public function eligiblePlans(Subscription $subscription, ?Collection $catalog = null): Collection
    {
        $next = PlanItems::pending($subscription->items, now())->first() ?? PlanItems::effective($subscription->items, now());
        $current = $next?->plan_id;

        return ($catalog ?? $this->purchasablePlans())
            ->reject(fn (Plan $plan): bool => $plan->id === $current)
            ->filter(fn (Plan $plan): bool => in_array($subscription->billing_period, $this->catalog->periods($plan, $subscription->currency->value), true))
            ->values();
    }

    /**
     * Onay sayfasının verisi (yazma yok): mevcut plan, yeni plan, tutarlar ve yürürlük tarihi. Yükseltmede şimdi ödenecek
     * fark, siparişle aynı fiyatlayıcıdan (orantı + vergi) hesaplanır; sağlayıcıya gidilmez.
     *
     * @return array{upgrade: bool, revert: bool, code: string, currentPlan: string, currentAmount: string, newPlan: string, newAmount: string, effective: string|null, due: string|null, expected: string}
     *
     * @throws CheckoutRejected
     */
    public function previewPlanChange(Subscription $subscription, string $planCode): array
    {
        $plan = $this->plan($planCode);
        $currency = $subscription->currency->value;

        return $this->rejecting(function () use ($subscription, $plan, $currency): array {
            $change = $this->subscriptions->previewPlanChange($subscription, $plan);
            $due = $change->upgrade ? $this->upgradeTotal($subscription, $plan, $change->difference) : null;

            return [
                'upgrade' => $change->upgrade,
                'revert' => $change->revert,
                'code' => $plan->code,
                'currentPlan' => (string) $change->current->plan?->name,
                'currentAmount' => PortalFormat::money($change->current->unit_amount, $currency),
                'newPlan' => (string) $plan->name,
                'newAmount' => PortalFormat::money($change->price, $currency),
                'effective' => $change->upgrade || $change->revert ? null : PortalFormat::date($subscription->current_period_end),
                'due' => $due === null ? null : PortalFormat::money($due, $currency),
                // Onaylanan tutarın parmak izi: sayfa açıkken fiyat değişirse onay yeniden istenir.
                'expected' => $due ?? $change->price,
            ];
        });
    }

    /**
     * Plan değişikliği. Yükseltmede ödenecek fark siparişi döner (ödeme gerekir); düşürmede dönem sonuna planlanır, null döner.
     *
     * @throws CheckoutRejected
     */
    public function changePlan(Subscription $subscription, string $planCode): ?Order
    {
        // Her yükseltme yeni sipariş + sağlayıcı oturumu üretir: müşteri başına saatlik sınır kötüye kullanımı keser.
        $limiterKey = 'billing-plan-change:'.$subscription->customer_id;

        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('billing.portal.plan_changes_per_hour', 5))) {
            throw new CheckoutRejected('form', 'site_customer_area.errors.rate_limited');
        }

        RateLimiter::hit($limiterKey, 3600);

        $plan = $this->plan($planCode);

        return $this->rejecting(fn (): ?Order => $this->subscriptions->changePlan($subscription, $plan));
    }

    /** @throws CheckoutRejected */
    private function plan(string $code): Plan
    {
        return $this->catalog->plan($code) ?? throw new CheckoutRejected('plan', 'site_customer_area.errors.plan_unavailable');
    }

    /**
     * Fiyat/vergi/abonelik retlerini müşteriye gösterilecek rette birleştirir.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $action
     * @return TResult
     *
     * @throws CheckoutRejected
     */
    private function rejecting(Closure $action): mixed
    {
        try {
            return $action();
        } catch (RuntimeException $exception) {
            // Sipariş açılırken fırlatılan fiyat/vergi engelleri servis imzasında bildirilmediği için ortak tipte yakalanır.
            throw match (true) {
                $exception instanceof TaxBlocked => new CheckoutRejected('form', 'billing.enums.tax_block_reason.'.$exception->reason->value),
                $exception instanceof SubscriptionChangeRejected && $exception->translationKey !== null => new CheckoutRejected('form', $exception->translationKey),
                $exception instanceof SubscriptionChangeRejected, $exception instanceof PriceUnavailable => new CheckoutRejected('plan', 'site_customer_area.errors.plan_unavailable'),
                default => $exception,
            };
        }
    }

    /** Yükseltmede şimdi ödenecek, vergi dahil orantılı tutar. */
    private function upgradeTotal(Subscription $subscription, Plan $plan, string $difference): string
    {
        $customer = $subscription->customer;
        $now = CarbonImmutable::now();
        $quote = $this->quoter->quote(new QuoteRequest(
            $subscription->currency->value,
            $subscription->billing_period,
            [QuoteItem::plan($plan->id, $difference)],
            TaxContext::fromProfile($this->profiles->forCustomer($customer), (string) config('billing.seller_country'), $now),
            app()->getLocale(),
            customer: $customer,
            proration: new ProrationWindow($subscription->current_period_start, $subscription->current_period_end, $now),
        ));

        if ($quote->tax->isBlocked()) {
            throw new CheckoutRejected('form', 'billing.enums.tax_block_reason.'.$quote->tax->blockReason->value);
        }

        return $quote->total;
    }

    /**
     * Ödeme yöntemi ekleme/güncelleme için sağlayıcının barındırılan sayfasını açar ve adresini döndürür.
     *
     * @throws CheckoutRejected
     */
    public function startPaymentMethodSetup(Customer $customer, Subscription $subscription, string $returnUrl, string $cancelUrl): string
    {
        try {
            $gateway = $this->gateways->forKey($subscription->gateway);

            return $gateway->createMethodSetup(new SetupRequest(
                $customer->email,
                $customer->locale,
                $returnUrl,
                $cancelUrl,
                $subscription->defaultPaymentMethod?->provider_customer_ref,
                [
                    'customer_public_id' => $customer->public_id,
                    'subscription_public_id' => $subscription->public_id,
                    'currency' => $subscription->currency->value,
                ],
            ))->url;
        } catch (GatewayUnavailable|GatewayRejected|LogicException $exception) {
            Log::warning('billing.method_setup_failed', ['customer' => $customer->public_id, 'error' => $exception::class]);

            throw new CheckoutRejected('form', 'site_customer_area.errors.gateway_unavailable');
        }
    }
}
