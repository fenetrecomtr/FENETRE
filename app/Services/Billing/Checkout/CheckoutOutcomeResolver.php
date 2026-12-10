<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\License;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\Processing\PaymentSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Dönüş sayfası için siparişin sonucunu çözer. Tarayıcıdan gelen hiçbir veri kanıt sayılmaz: açık ödeme varsa
 * durum sağlayıcıdan okunur (`PaymentSyncService`, idempotent), sonuç ödeme/sipariş kayıtlarından türetilir.
 * Çağrı idempotenttir: aynı sayfa istenildiği kadar yenilenebilir, ikinci sipariş/fatura/anahtar oluşmaz; yalnız ödeme
 * durumu senkronu ve anahtarın ilk gösterim işareti yazılır.
 */
final class CheckoutOutcomeResolver
{
    /** Sonucun otomatik beklendiği süre (saniye); aşılınca "e-posta ile bildirilecek" mesajı gösterilir. */
    private const WAIT_WINDOW_SECONDS = 120;

    /** İlk gösterimden sonra aynı sayfanın yenilenmesine (çizim hatası, çift sekme) izin verilen süre (dakika). */
    private const KEY_REVEAL_GRACE_MINUTES = 5;

    public function __construct(private readonly PaymentSyncService $sync) {}

    public function resolve(Order $order): CheckoutOutcome
    {
        $payment = $order->payments()->latest('id')->first();

        if ($payment !== null && $this->sync->canSync($payment)) {
            $this->refresh($payment);
            $order->refresh();
            $payment = $order->payments()->latest('id')->first();
        }

        $state = $this->state($order, $payment);
        $delayed = in_array($state, [CheckoutState::Processing, CheckoutState::Activating], true) && $this->windowPassed($order, $payment);

        return new CheckoutOutcome(
            $state,
            $order,
            $this->retryable($order, $state),
            $delayed,
            $state === CheckoutState::Success ? $this->invoice($order) : null,
            $state === CheckoutState::Success ? $this->revealKeyOnce($order) : null,
        );
    }

    private function refresh(Payment $payment): void
    {
        try {
            $this->sync->sync($payment);
        } catch (GatewayUnavailable|GatewayRejected $exception) {
            // Sağlayıcıya ulaşılamadı: mevcut kayıt gösterilir, webhook/uzlaştırma işi tamamlar.
            Log::warning('billing.return_sync_failed', ['payment' => $payment->public_id, 'error' => $exception::class]);
        }
    }

    private function state(Order $order, ?Payment $payment): CheckoutState
    {
        if ($payment?->needs_review === true) {
            return CheckoutState::Review;
        }

        return match ($order->status) {
            OrderStatus::Fulfilled, OrderStatus::Refunded, OrderStatus::PartiallyRefunded => CheckoutState::Success,
            OrderStatus::Paid => CheckoutState::Activating,
            OrderStatus::Expired => CheckoutState::Expired,
            OrderStatus::Cancelled => CheckoutState::Cancelled,
            OrderStatus::Failed => CheckoutState::Failed,
            OrderStatus::Pending, OrderStatus::Cart => $this->pending($order, $payment),
        };
    }

    private function pending(Order $order, ?Payment $payment): CheckoutState
    {
        return match ($payment?->status) {
            PaymentStatus::Created, PaymentStatus::RequiresAction, PaymentStatus::Processing => $this->windowPassed($order, $payment) ? CheckoutState::Incomplete : CheckoutState::Processing,
            PaymentStatus::Failed => CheckoutState::Failed,
            default => CheckoutState::Incomplete,
        };
    }

    private function windowPassed(Order $order, ?Payment $payment): bool
    {
        $since = $order->paid_at ?? ($payment === null ? null : $payment->created_at) ?? $order->placed_at;

        return $since === null || $since->diffInSeconds(now(), true) > self::WAIT_WINDOW_SECONDS;
    }

    private function retryable(Order $order, CheckoutState $state): bool
    {
        return in_array($state, [CheckoutState::Failed, CheckoutState::Incomplete], true)
            && in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)
            && ($order->expires_at === null || $order->expires_at->isFuture());
    }

    private function invoice(Order $order): ?Invoice
    {
        return $order->invoices()->where('series', InvoiceSeries::Invoice->value)->latest('id')->first();
    }

    /**
     * Lisans anahtarı yalnız bir kez gösterilir; sonraki görüntülemelerde yerine e-posta bilgisi çıkar. İşaret siparişte
     * kalıcıdır (önbellek temizliğinden etkilenmez) ve atomik atanır; ilk gösterimden kısa süre sonra yenilenen sayfa
     * (çizim hatası, çift sekme) anahtarı yeniden görür.
     */
    private function revealKeyOnce(Order $order): ?string
    {
        if ($order->license_id === null) {
            return null;
        }

        $claimed = Order::query()->whereKey($order->id)->whereNull('license_key_revealed_at')->update(['license_key_revealed_at' => now()]) === 1;

        if (! $claimed) {
            $revealedAt = CarbonImmutable::make(Order::query()->whereKey($order->id)->value('license_key_revealed_at'));

            if ($revealedAt === null || $revealedAt->lt(now()->subMinutes(self::KEY_REVEAL_GRACE_MINUTES))) {
                return null;
            }
        }

        return License::query()->find($order->license_id)?->key;
    }
}
