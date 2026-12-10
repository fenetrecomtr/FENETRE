<?php

namespace App\Services\Billing\Checkout;

use App\Contracts\Billing\SellerIdentityProvider;
use App\Contracts\Billing\TaxIdVerifier;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Models\Customer;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\Quote;
use App\Services\Billing\Pricing\QuoteRequest;
use App\Services\Billing\Tax\TaxContext;
use App\Services\Billing\Tax\TaxIdVerification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Sepet özetini ve vergi önizlemesini üretir: seçim + alıcı ülkesi/vergi numarası -> sunucuda hesaplanmış teklif.
 * Müşteri kaydı AÇMAZ ve hiçbir şey yazmaz; ülke ve vergi numarası ancak sipariş yerleştirilirken kalıcılaşır.
 */
final class CheckoutPreviewer
{
    /** AB KDV doğrulama sonucunun önbellek ömrü (saniye): aynı numaranın tekrar tekrar dış servise sorulmasını önler. */
    private const VIES_CACHE_SECONDS = 600;

    public function __construct(
        private readonly PriceQuoter $quoter,
        private readonly SellerIdentityProvider $seller,
        private readonly TaxIdVerifier $verifier,
        private readonly TaxIdClassifier $classifier,
        private readonly CheckoutGuard $guard,
    ) {}

    /**
     * Vergi numarasını türüne göre doğrular; numara yoksa doğrulama yapılmaz. Dış servise (VIES) giden kesin sonuçlar
     * (geçerli/geçersiz) ülke + numara anahtarıyla kısa süre önbelleğe alınır; `unavailable` önbelleğe alınmaz, böylece
     * servis düzelince bir sonraki istek yeniden sorar.
     */
    public function verifyTaxId(string $country, ?string $normalizedTaxId): TaxIdVerification
    {
        if ($normalizedTaxId === null) {
            return new TaxIdVerification(TaxIdStatus::Unchecked, '');
        }

        $type = $this->classifier->classify($country, $normalizedTaxId);

        if ($type !== TaxIdType::EuVat) {
            return $this->verifier->verify($type, $normalizedTaxId, $country);
        }

        $key = 'billing:vies:'.hash('sha256', strtoupper($country).'|'.$normalizedTaxId);
        $cached = Cache::get($key);

        if (is_string($cached) && ($status = TaxIdStatus::tryFrom($cached)) !== null) {
            return new TaxIdVerification($status, $normalizedTaxId);
        }

        $verification = $this->verifier->verify($type, $normalizedTaxId, $country);

        if ($verification->status !== TaxIdStatus::Unavailable) {
            Cache::put($key, $verification->status->value, self::VIES_CACHE_SECONDS);
        }

        return $verification;
    }

    public function preview(CheckoutSelection $selection, string $country, ?string $taxId, string $locale, ?string $ip, ?Customer $customer = null): CheckoutPreview
    {
        $normalized = $this->classifier->normalize($taxId);
        $type = $this->classifier->classify($country, $normalized);
        $verification = $this->verifyTaxId($country, $normalized);

        if ($normalized !== null && $verification->status === TaxIdStatus::Invalid) {
            return new CheckoutPreview(null, new CheckoutRejected('tax_id', 'billing_checkout.errors.tax_id_invalid'), null, $verification->status);
        }

        $context = new TaxContext(
            $this->seller->countryCode(),
            $country,
            $type,
            $verification->status,
            $normalized !== null && ! in_array($type, [TaxIdType::None, TaxIdType::TrTckn], true),
            CarbonImmutable::now(),
        );

        $couponProblem = null;
        $coupon = $selection->coupon !== null && $selection->coupon !== '' ? $selection->coupon : null;

        if ($coupon !== null) {
            try {
                $this->guard->assertCanTryCoupon($ip);
            } catch (CheckoutRejected $rejected) {
                $couponProblem = $rejected;
                $coupon = null;
            }
        }

        try {
            $quote = $this->quote($selection, $context, $locale, $coupon, $customer);
        } catch (CouponRejected $rejected) {
            $couponProblem = new CheckoutRejected('coupon', 'billing.enums.coupon_rejection.'.$rejected->reason->value);

            try {
                $quote = $this->quote($selection, $context, $locale, null, $customer);
            } catch (PriceUnavailable) {
                return new CheckoutPreview(null, new CheckoutRejected('form', 'billing_checkout.errors.price_unavailable'), $couponProblem, $verification->status);
            }
        } catch (PriceUnavailable) {
            return new CheckoutPreview(null, new CheckoutRejected('form', 'billing_checkout.errors.price_unavailable'), null, $verification->status);
        }

        $blocker = $quote->tax->isBlocked()
            ? new CheckoutRejected('form', 'billing.enums.tax_block_reason.'.$quote->tax->blockReason->value)
            : null;

        return new CheckoutPreview($quote, $blocker, $couponProblem, $verification->status);
    }

    /** @throws CouponRejected|PriceUnavailable */
    private function quote(CheckoutSelection $selection, TaxContext $context, string $locale, ?string $coupon, ?Customer $customer): Quote
    {
        return $this->quoter->quote(new QuoteRequest(
            $selection->currency,
            $selection->period,
            $selection->items(),
            $context,
            $locale,
            $coupon,
            $customer,
        ));
    }
}
