<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Payment;
use App\Models\Customer;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Ödeme akışı kötüye kullanım sınırları: kupon denemesi (kupon tahmini), IP/e-posta başına sipariş oluşturma
 * (kart deneme saldırısı) ve art arda başarısız ödemeden sonra bekleme. Sınırlar kalıcı önbellekte tutulur.
 */
final class CheckoutGuard
{
    private const COUPON_PER_MINUTE = 10;

    private const ORDERS_PER_IP_PER_MINUTE = 10;

    private const ORDERS_PER_EMAIL_PER_MINUTE = 5;

    private const FAILED_PAYMENT_LIMIT = 5;

    private const FAILED_PAYMENT_WINDOW_MINUTES = 60;

    /** @throws CheckoutRejected */
    public function assertCanTryCoupon(?string $ip): void
    {
        $this->consume('billing-coupon:'.($ip ?? 'unknown'), self::COUPON_PER_MINUTE, 60, new CheckoutRejected('coupon', 'billing_checkout.errors.rate_limited'));
    }

    /** @throws CheckoutRejected */
    public function assertCanPlaceOrder(?string $ip, string $email): void
    {
        $limited = new CheckoutRejected('form', 'billing_checkout.errors.rate_limited');

        $this->consume('billing-order-ip:'.($ip ?? 'unknown'), self::ORDERS_PER_IP_PER_MINUTE, 60, $limited);
        $this->consume('billing-order-email:'.hash('sha256', mb_strtolower($email)), self::ORDERS_PER_EMAIL_PER_MINUTE, 60, $limited);
    }

    /** Müşterinin son bir saatteki başarısız ödeme sayısı sınıra ulaştıysa yeni ödeme açılmaz. */
    public function assertPaymentsAllowed(Customer $customer): void
    {
        $failed = Payment::query()
            ->where('customer_id', $customer->id)
            ->where('status', PaymentStatus::Failed->value)
            ->where('updated_at', '>=', now()->subMinutes(self::FAILED_PAYMENT_WINDOW_MINUTES))
            ->count();

        if ($failed >= self::FAILED_PAYMENT_LIMIT) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.too_many_failures');
        }
    }

    /** @throws CheckoutRejected */
    private function consume(string $key, int $maxAttempts, int $decaySeconds, CheckoutRejected $rejection): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw $rejection;
        }

        RateLimiter::hit($key, $decaySeconds);
    }
}
