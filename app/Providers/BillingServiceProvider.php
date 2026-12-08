<?php

namespace App\Providers;

use App\Contracts\Billing\ExchangeRateSource;
use App\Contracts\Billing\MoneyCalculator;
use App\Contracts\Billing\SellerIdentityProvider;
use App\Contracts\Billing\TaxIdVerifier;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Coupon;
use App\Models\Billing\CouponRedemption;
use App\Models\Billing\ExchangeRate;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use App\Models\Billing\PaymentEvent;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\Billing\TaxRate;
use App\Policies\BillingCouponPolicy;
use App\Policies\BillingCouponRedemptionPolicy;
use App\Policies\BillingDisputePolicy;
use App\Policies\BillingEventPolicy;
use App\Policies\BillingExchangeRatePolicy;
use App\Policies\BillingInvoicePolicy;
use App\Policies\BillingLedgerPolicy;
use App\Policies\BillingOrderPolicy;
use App\Policies\BillingPaymentMethodPolicy;
use App\Policies\BillingPaymentPolicy;
use App\Policies\BillingProfilePolicy;
use App\Policies\BillingRefundPolicy;
use App\Policies\BillingSubscriptionPolicy;
use App\Policies\BillingTaxRatePolicy;
use App\Services\Billing\ExchangeRates\TcmbRateFetcher;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Invoicing\ConfigSellerIdentityProvider;
use App\Services\Billing\Money\BrickMoneyCalculator;
use App\Services\Billing\Tax\TaxIdValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Faturalama: sözleşme bağları (para aritmetiği, kur kaynağı, vergi no doğrulama, satıcı kimliği), model politikaları,
 * ödeme sağlayıcısı yönlendirmesi, oran sınırlayıcıları ve olay dinleyicileri için ortak kayıt noktası.
 *
 * Model klasörü `App\Models\Billing` olduğundan politikalar otomatik keşfedilmez; burada açıkça eşlenir.
 */
class BillingServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> Model => politika */
    private const POLICIES = [
        BillingProfile::class => BillingProfilePolicy::class,
        PaymentMethod::class => BillingPaymentMethodPolicy::class,
        TaxRate::class => BillingTaxRatePolicy::class,
        Coupon::class => BillingCouponPolicy::class,
        CouponRedemption::class => BillingCouponRedemptionPolicy::class,
        Subscription::class => BillingSubscriptionPolicy::class,
        Order::class => BillingOrderPolicy::class,
        Invoice::class => BillingInvoicePolicy::class,
        Payment::class => BillingPaymentPolicy::class,
        PaymentEvent::class => BillingEventPolicy::class,
        Refund::class => BillingRefundPolicy::class,
        PaymentDispute::class => BillingDisputePolicy::class,
        LedgerEntry::class => BillingLedgerPolicy::class,
        ExchangeRate::class => BillingExchangeRatePolicy::class,
    ];

    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        $this->app->singleton(MoneyCalculator::class, BrickMoneyCalculator::class);
        $this->app->singleton(ExchangeRateSource::class, TcmbRateFetcher::class);
        $this->app->singleton(TaxIdVerifier::class, TaxIdValidator::class);
        $this->app->singleton(SellerIdentityProvider::class, ConfigSellerIdentityProvider::class);
        $this->app->singleton(GatewayRouter::class);
    }

    /** Politika, dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        foreach (self::POLICIES as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Webhook ucu IP başına dakikada sınırlıdır (sağlayıcı yeniden denemeleri ve kötüye kullanım için).
        RateLimiter::for('billing-webhook', fn (Request $request): Limit => Limit::perMinute((int) config('billing.webhook.rate_limit_per_minute'))->by((string) $request->ip()));
    }
}
