<?php

namespace App\Services\Billing\Checkout;

use App\Contracts\Billing\MoneyCalculator;
use App\Models\Billing\Order;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Tax\TaxBlocked;
use App\Services\Billing\Tax\TaxIdVerification;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ödeme akışının tek giriş noktası: özet -> sipariş yerleştirme -> sağlayıcı oturumu.
 *
 * IDEMPOTENTTİR: her form gösterimi benzersiz bir `flowToken` taşır; aynı belirteçle yapılan tekrarlar (çift
 * tıklama, geri tuşu, ağ yeniden denemesi) AYNI siparişe ve AYNI sağlayıcı adresine çözülür, ikinci sipariş
 * oluşmaz. Eşzamanlı istekler kilitle sıraya alınır. Tutarı istemci belirlemez: sipariş fiyatı sunucuda hesaplanır
 * ve formun gösterdiği tutarla (`expectedTotal`) uyuşmuyorsa sipariş yerleştirilmeden reddedilir.
 */
final class CheckoutService
{
    /** Belirteç -> sipariş eşlemesinin ömrü (saniye); sipariş geçerlilik süresini karşılar. */
    private const TOKEN_TTL_SECONDS = 172800;

    /** Eşzamanlı istek kilidinin azami tutulma ve beklenme süreleri (saniye). */
    private const LOCK_SECONDS = 30;

    private const LOCK_WAIT_SECONDS = 10;

    public function __construct(
        private readonly CheckoutPreviewer $previewer,
        private readonly CheckoutCustomerResolver $customers,
        private readonly CheckoutGuard $guard,
        private readonly OrderService $orders,
        private readonly PaymentSessionOpener $sessions,
        private readonly CheckoutLinks $links,
        private readonly ConversionTracker $tracker,
        private readonly TaxIdClassifier $classifier,
        private readonly MoneyCalculator $money,
    ) {}

    /**
     * @throws CheckoutRejected Kurtarılabilir ret (form hatası olarak gösterilir)
     * @throws ExistingCustomerConflict E-posta başka bir vergi bilgisiyle kayıtlı
     */
    public function submit(CheckoutSelection $selection, CheckoutBuyer $buyer, CheckoutContext $context, string $flowToken, ?string $expectedTotal = null): CheckoutStart
    {
        $key = 'billing:checkout:'.hash('sha256', $flowToken);

        if (($known = $this->known($key, false)) !== null) {
            return $known;
        }

        $lock = Cache::lock($key.':lock', self::LOCK_SECONDS);

        try {
            $lock->block(self::LOCK_WAIT_SECONDS);
        } catch (LockTimeoutException) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.busy');
        }

        try {
            return $this->known($key, true) ?? $this->placeAndOpen($key, $selection, $buyer, $context, $flowToken, $expectedTotal);
        } catch (CheckoutRejected $rejected) {
            $this->tracker->rejected($flowToken, $rejected->messageKey);

            throw $rejected;
        } finally {
            $lock->release();
        }
    }

    /**
     * Bu belirteçle daha önce yerleştirilmiş siparişin başlangıcı (yoksa null). Sağlayıcı oturumu henüz açılmamışsa
     * yalnız kilit altında (`$mayOpen`) açılır; kilitsiz hızlı yol yalnız tamamlanmış kayıtları döndürür.
     */
    private function known(string $key, bool $mayOpen): ?CheckoutStart
    {
        $entry = Cache::get($key);

        if (! is_array($entry) || ! isset($entry['order'])) {
            return null;
        }

        $order = Order::query()->where('public_id', $entry['order'])->first();

        if ($order === null) {
            return null;
        }

        if (is_string($entry['url'] ?? null)) {
            return new CheckoutStart($order, $entry['url']);
        }

        return $mayOpen ? $this->open($key, $order) : null;
    }

    private function placeAndOpen(string $key, CheckoutSelection $selection, CheckoutBuyer $buyer, CheckoutContext $context, string $flowToken, ?string $expectedTotal): CheckoutStart
    {
        $this->guard->assertCanPlaceOrder($context->ip, $buyer->email);

        $preview = $this->previewer->preview($selection, $buyer->country, $buyer->taxId, $buyer->locale, $context->ip);

        if ($preview->blocker !== null) {
            throw $preview->blocker;
        }

        if ($preview->couponProblem !== null) {
            throw $preview->couponProblem;
        }

        if ($preview->quote === null) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.price_unavailable');
        }

        if ($expectedTotal !== null && $this->money->compare($expectedTotal, $preview->quote->total) !== 0) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.price_changed');
        }

        $normalized = $this->classifier->normalize($buyer->taxId);
        $type = $this->classifier->classify($buyer->country, $normalized);
        // Önizlemenin doğrulama sonucu yeniden kullanılır: ikinci bir dış çağrı yapılmaz ve iki sonuç birbirinden ayrışamaz.
        $verification = new TaxIdVerification($preview->taxIdStatus, $normalized ?? '');

        try {
            // Müşteri kaydı ve sipariş birlikte işlenir: sipariş yerleştirilemezse yetim müşteri kaydı kalmaz.
            $order = DB::transaction(function () use ($buyer, $normalized, $type, $verification, $selection, $context): Order {
                $customer = $this->customers->resolve($buyer, $normalized, $type, $verification, $selection->currency);

                return $this->orders->place(new PlaceOrderRequest(
                    $customer,
                    $selection->currency,
                    $selection->period,
                    $selection->items(),
                    couponCode: $selection->coupon !== null && $selection->coupon !== '' ? $selection->coupon : null,
                    locale: $buyer->locale,
                    ip: $context->ip,
                    userAgent: $context->userAgent,
                ));
            });
        } catch (TaxBlocked $blocked) {
            throw new CheckoutRejected('form', 'billing.enums.tax_block_reason.'.$blocked->reason->value);
        } catch (CouponRejected $rejected) {
            throw new CheckoutRejected('coupon', 'billing.enums.coupon_rejection.'.$rejected->reason->value);
        } catch (PriceUnavailable) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.price_unavailable');
        }

        $this->links->token($order);
        $this->tracker->placed($flowToken, $order);
        Cache::put($key, ['order' => $order->public_id, 'url' => null], self::TOKEN_TTL_SECONDS);

        return $this->open($key, $order);
    }

    private function open(string $key, Order $order): CheckoutStart
    {
        $session = $this->sessions->open($order);

        Cache::put($key, ['order' => $order->public_id, 'url' => $session->url], self::TOKEN_TTL_SECONDS);

        return new CheckoutStart($order, $session->url);
    }
}
