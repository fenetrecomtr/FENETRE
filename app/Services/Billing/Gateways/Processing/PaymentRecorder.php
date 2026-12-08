<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentMethod;

/** Sipariş için ödeme denemesi satırı açar; `public_id` sağlayıcıya idempotency anahtarı olarak gider. */
final class PaymentRecorder
{
    public function open(Order $order, PaymentKind $kind, GatewayKey $gateway, ?PaymentMethod $method = null, ?string $manualReference = null): Payment
    {
        $payment = new Payment;
        $payment->forceFill([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'payment_method_id' => $method?->id,
            'kind' => $kind,
            'attempt_no' => (int) $order->payments()->max('attempt_no') + 1,
            'gateway' => $gateway,
            'amount' => $order->total,
            'currency' => $order->currency,
            'status' => PaymentStatus::Created,
            'manual_reference' => $manualReference,
            'expires_at' => $order->expires_at,
        ])->save();

        return $payment;
    }
}
