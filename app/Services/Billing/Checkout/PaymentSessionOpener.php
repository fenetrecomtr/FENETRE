<?php

namespace App\Services\Billing\Checkout;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentMethodStatus;
use App\Enums\Billing\PaymentStatus;
use App\Jobs\Billing\FulfillOrder;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentMethod;
use App\Services\Billing\Gateways\Data\BuyerDetails;
use App\Services\Billing\Gateways\Data\CheckoutItem;
use App\Services\Billing\Gateways\Data\CheckoutRequest;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\PaymentLock;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use App\Services\Billing\Gateways\Processing\PaymentStateMachine;
use App\Services\Billing\Gateways\Processing\PaymentSyncService;
use App\Services\Billing\Orders\OrderService;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Bekleyen bir sipariş için barındırılan ödeme oturumu açar (ilk ödeme, yeniden deneme, tahsilat bağlantısı).
 * Her çağrı yeni bir ödeme denemesi satırı ve sağlayıcı oturumu üretir; önceki açık oturum varsa önce sağlayıcıdan
 * güncel durumu okunur (müşteri zaten ödediyse yeni oturum AÇILMAZ), ödenmediyse iptal edilir.
 * Kart verisi bu sınıfa hiçbir yoldan girmez.
 */
final class PaymentSessionOpener
{
    /** @var list<PaymentStatus> */
    private const OPEN = [PaymentStatus::Created, PaymentStatus::RequiresAction, PaymentStatus::Processing];

    /**
     * Kilidin tutulma süresi, kritik bölümün en kötü süresinden uzun olmalıdır: açık deneme senkronu (yeniden denemeli),
     * iptal ve oturum oluşturma en kötü durumda 5 sağlayıcı çağrısı eder; her biri `http_timeout_seconds` kadar sürebilir. Süre dolarsa bekleyen ikinci istek kilidi alıp ikinci ödenebilir oturum açabilirdi.
     */
    private const LOCK_CALLS_WORST_CASE = 5;

    /** Kilidin beklenme süresi (saniye). */
    private const LOCK_WAIT_SECONDS = 10;

    public function __construct(
        private readonly GatewayRouter $gateways,
        private readonly PaymentRecorder $recorder,
        private readonly PaymentStateMachine $states,
        private readonly PaymentSyncService $sync,
        private readonly CheckoutLinks $links,
        private readonly CheckoutGuard $guard,
        private readonly OrderService $orders,
        private readonly MoneyCalculator $money,
    ) {}

    /**
     * Aynı sipariş için eşzamanlı açılışlar (çift tıklama, iki sekme) sıraya alınır: ikinci çağrı birincinin oturumunu
     * sağlayıcıdan okuyup kapatır; böylece aynı anda iki ödenebilir oturum yaşamaz.
     *
     * @throws CheckoutRejected
     */
    public function open(Order $order, PaymentKind $kind = PaymentKind::Checkout): CheckoutSession
    {
        return $this->locked($order, fn (): CheckoutSession => $this->openLocked($order, $kind));
    }

    /**
     * Yerine yenisi geçecek ödenmemiş siparişi kapatır: açık oturumlar sağlayıcıdan okunup kapatılır ve `$cancel` kilit
     * bırakılmadan çalışır (araya yeni oturum açılamaz). Sipariş zaten kapanmışsa hiçbir şey yapılmaz.
     *
     * @param  Closure(Order): void  $cancel
     *
     * @throws CheckoutRejected sipariş bu arada ödendiyse, bir oturum kapatılamadıysa ya da kilit alınamadıysa
     */
    public function retire(Order $order, Closure $cancel): void
    {
        $this->locked($order, function () use ($order, $cancel): void {
            $order = $order->fresh() ?? $order;

            if ($this->isPayable($order)) {
                $this->settleOpenAttempts($order);
                $order = $order->fresh() ?? $order;
            }

            if ($order->status->isPaidOrBeyond() || $order->payments()->where('status', PaymentStatus::Succeeded->value)->where('needs_review', false)->exists()) {
                throw new CheckoutRejected('form', 'site_customer_area.errors.upgrade_paid');
            }

            if (! $this->isPayable($order)) {
                return;
            }

            // Sağlayıcıda hâlâ ödenebilir bir oturum yaşıyorsa sipariş iptal edilmez.
            if ($this->openAttempts($order)->whereNotNull('provider_session_ref')->exists()) {
                throw new CheckoutRejected('form', 'billing_checkout.errors.gateway_unavailable');
            }

            $cancel($order);
        });
    }

    /** Kilit ömrü (saniye): en kötü durumdaki sağlayıcı çağrıları toplamı + pay. */
    private function lockSeconds(): int
    {
        return self::LOCK_CALLS_WORST_CASE * (int) config('billing.gateways.http_timeout_seconds', 20) + 20;
    }

    /**
     * Sipariş başına oturum kilidi.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $action
     * @return TResult
     *
     * @throws CheckoutRejected
     */
    private function locked(Order $order, Closure $action): mixed
    {
        try {
            return Cache::lock('billing:open-session:'.$order->public_id, $this->lockSeconds())->block(self::LOCK_WAIT_SECONDS, $action);
        } catch (LockTimeoutException) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.busy');
        }
    }

    /** @throws CheckoutRejected */
    private function openLocked(Order $order, PaymentKind $kind): CheckoutSession
    {
        $order = $order->fresh(['items', 'customer']) ?? $order;

        $this->assertPayable($order);
        $this->guard->assertPaymentsAllowed($order->customer);
        $this->settleOpenAttempts($order);

        $order = $order->fresh(['items', 'customer']) ?? $order;
        $this->assertPayable($order);

        if (! $this->money->isPositive($order->total)) {
            return $this->completeFree($order);
        }

        $gateway = $this->gateways->forCurrency($order->currency->value)
            ?? throw new CheckoutRejected('form', 'billing_checkout.errors.currency_unavailable');

        $payment = $this->recorder->open($order, $kind, $gateway->key());

        try {
            $session = $gateway->createCheckout(new CheckoutRequest(
                $payment->public_id,
                $order->total,
                $order->currency->value,
                (string) $order->bill_email,
                (string) $order->locale,
                $this->links->returnUrl($order),
                $this->links->cancelUrl($order),
                $order->items->map(fn (OrderItem $item): CheckoutItem => new CheckoutItem($item->description, $item->total))->all(),
                ['order_public_id' => $order->public_id],
                $this->shouldSaveMethod($order),
                $this->providerCustomerReference($order, $gateway->key()),
                BuyerDetails::fromOrder($order),
            ));
        } catch (GatewayUnavailable|GatewayRejected $exception) {
            Log::warning('billing.checkout_session_failed', ['order' => $order->public_id, 'gateway' => $gateway->key()->value, 'error' => $exception::class]);
            $this->states->transition($payment, PaymentStatus::Failed);

            throw new CheckoutRejected('form', 'billing_checkout.errors.gateway_unavailable');
        }

        $payment->forceFill(['provider_session_ref' => $session->providerSessionReference])->save();

        return $session;
    }

    /**
     * Tutarı sıfır olan sipariş (örn. %100 kupon) sağlayıcıya gitmez: sağlayıcılar sıfır tutarı reddeder. Sipariş
     * doğrudan `paid` yapılıp karşılanır ve müşteri dönüş sayfasına yönlendirilir.
     */
    private function completeFree(Order $order): CheckoutSession
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                $this->orders->markPaid($locked);
                DB::afterCommit(fn () => FulfillOrder::dispatch($locked->id));
            }
        });

        return new CheckoutSession($this->links->returnUrl($order), 'free:'.$order->public_id);
    }

    /**
     * Yinelenen tahsilat doğuran siparişte (abonelik, yenileme, plan/modül değişikliği) yöntem sağlayıcıda saklanır;
     * abonelik satın alımı otomatik yenilemeyi kabul etmek demektir. Tek seferlik/elle siparişte kart saklanmaz.
     */
    private function shouldSaveMethod(Order $order): bool
    {
        return ! in_array($order->type, [OrderType::OneTime, OrderType::Manual], true);
    }

    /** Müşterinin bu sağlayıcıda zaten kayıtlı müşteri/kart-kullanıcı referansı (yeni kart aynı kaydın altına eklenir). */
    private function providerCustomerReference(Order $order, GatewayKey $gateway): ?string
    {
        if ($order->customer_id === null) {
            return null;
        }

        $reference = PaymentMethod::query()
            ->where('customer_id', $order->customer_id)
            ->where('gateway', $gateway->value)
            ->where('status', PaymentMethodStatus::Active->value)
            ->whereNotNull('provider_customer_ref')
            ->latest('id')
            ->value('provider_customer_ref');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    /** @throws CheckoutRejected */
    private function assertPayable(Order $order): void
    {
        if ($order->status->isPaidOrBeyond()) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.already_paid');
        }

        if (! $this->isPayable($order)) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.order_not_payable');
        }

        if ($order->expires_at !== null && $order->expires_at->isPast()) {
            throw new CheckoutRejected('form', 'billing_checkout.errors.order_expired');
        }
    }

    private function isPayable(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true);
    }

    /** @return HasMany<Payment, Order> */
    private function openAttempts(Order $order): HasMany
    {
        return $order->payments()->whereIn('status', array_map(fn (PaymentStatus $status): string => $status->value, self::OPEN));
    }

    /** Denemeyi iptal eder; satır kilitli yeniden okunur, yarışta ödenmiş/sonuçlanmış deneme iptal edilmez. */
    private function cancelAttempt(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            [$locked] = PaymentLock::acquire($payment);

            if (in_array($locked->status, self::OPEN, true)) {
                $this->states->transition($locked, PaymentStatus::Cancelled);
            }
        });
    }

    /** Açık denemeleri sağlayıcıdan okur; sonuçlanmamışsa oturumu kapatıp iptal eder (ödenmişse kalır). */
    private function settleOpenAttempts(Order $order): void
    {
        $this->openAttempts($order)->each(function (Payment $payment): void {
            try {
                $this->sync->sync($payment);
                $payment->refresh();

                if (in_array($payment->status, self::OPEN, true) && $payment->provider_session_ref !== null) {
                    $this->gateways->forKey($payment->gateway)->cancelCheckout($payment->provider_session_ref);
                    $this->cancelAttempt($payment);
                }
            } catch (GatewayUnavailable|GatewayRejected $exception) {
                // Önceki oturum kapatılamadı: açık kalır; çift ödeme olursa ödeme incelemeye düşer.
                Log::warning('billing.checkout_attempt_close_failed', ['payment' => $payment->public_id, 'error' => $exception::class]);
            }
        });
    }
}
