<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Payment;
use App\Services\Billing\Gateways\Data\BuyerDetails;
use App\Services\Billing\Gateways\Data\ChargeRequest;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\FailureCode;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\ApplyResult;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Gateways\Processing\PaymentStateMachine;

/**
 * Yenileme ödemesini kayıtlı yöntemle sağlayıcıdan tahsil eder. Aynı ödeme satırı yeniden denendiğinde çift çekim olmaz:
 * Stripe'a aynı idempotency anahtarı (`public_id`) gider; iyzico idempotency sunmadığı için sürücü çekimden önce aynı
 * `conversationId` ile tamamlanmış çekimi sorgular. Geçici sağlayıcı hatası istisna olarak yükselir
 * (kuyruk yeniden dener); kalıcı ret ödemeyi başarısız yapar ve dunning zincirini başlatır.
 */
final class RenewalCharger
{
    public function __construct(private readonly GatewayRouter $gateways, private readonly PaymentProcessor $processor, private readonly PaymentStateMachine $states) {}

    /** @throws GatewayUnavailable Yeniden denenebilir sağlayıcı hatası */
    public function charge(Payment $payment): ApplyResult
    {
        if ($payment->status !== PaymentStatus::Created) {
            return ApplyResult::unchanged();
        }

        $order = $payment->order()->firstOrFail();

        // Sipariş çekimden önce iptal edilmiş/kapanmış olabilir: kapalı siparişte sağlayıcıya gidilmez.
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
            $this->states->transition($payment, PaymentStatus::Cancelled);

            return ApplyResult::unchanged();
        }

        $method = $payment->paymentMethod;

        if ($method === null) {
            return $this->processor->apply($payment, $this->failure($payment, FailureCode::CARD_DECLINED));
        }

        try {
            $snapshot = $this->gateways->forKey($payment->gateway)->chargeStoredMethod(new ChargeRequest(
                $payment->public_id,
                $payment->amount,
                $payment->currency->value,
                $method->provider_method_ref,
                $method->provider_customer_ref,
                (string) $order->number,
                ['order_public_id' => $order->public_id, 'payment_public_id' => $payment->public_id, 'buyer_email' => (string) $order->bill_email],
                BuyerDetails::fromOrder($order),
            ));
        } catch (GatewayRejected) {
            $snapshot = $this->failure($payment, FailureCode::CARD_DECLINED);
        }

        return $this->processor->apply($payment, $snapshot);
    }

    /** Tüm yeniden denemeler tükendiğinde ödemeyi başarısız yapar (dunning devam eder). */
    public function abandon(Payment $payment): void
    {
        if ($payment->status === PaymentStatus::Created) {
            $this->processor->apply($payment, $this->failure($payment, FailureCode::GATEWAY_UNAVAILABLE));
        }
    }

    private function failure(Payment $payment, string $code): PaymentSnapshot
    {
        return new PaymentSnapshot(PaymentStatus::Failed, $payment->amount, $payment->currency->value, failureCode: $code);
    }
}
