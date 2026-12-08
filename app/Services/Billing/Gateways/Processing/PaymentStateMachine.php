<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Payment;
use App\Services\Billing\Orders\InvalidTransition;

/**
 * Ödeme durum geçişlerinin TEK yeri. Başarılı ödeme başarısıza dönmez (yalnız iade/itiraz yönüne gider);
 * `failed -> succeeded` kasıtlıdır: kullanıcı aynı oturumda kartı yeniden deneyebilir ve karar her zaman
 * sağlayıcıdan okunan güncel duruma göre verilir. `cancelled -> succeeded` de kasıtlıdır: biz bir denemeyi iptal etmiş
 * olsak bile (iyzico oturumu iptal edilemez; Stripe'ta iptal isteği ödemeyle yarışabilir) sağlayıcıda tahsil edilmiş
 * para kayıt dışı kalmaz; sipariş zaten ödenmişse ödeme incelemeye düşer.
 */
final class PaymentStateMachine
{
    /** @var array<string, list<PaymentStatus>> */
    private const TRANSITIONS = [
        'created' => [PaymentStatus::RequiresAction, PaymentStatus::Processing, PaymentStatus::Succeeded, PaymentStatus::Failed, PaymentStatus::Cancelled],
        'requires_action' => [PaymentStatus::Processing, PaymentStatus::Succeeded, PaymentStatus::Failed, PaymentStatus::Cancelled],
        'processing' => [PaymentStatus::RequiresAction, PaymentStatus::Succeeded, PaymentStatus::Failed, PaymentStatus::Cancelled],
        'failed' => [PaymentStatus::Succeeded],
        'succeeded' => [PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded, PaymentStatus::Disputed],
        'partially_refunded' => [PaymentStatus::Refunded, PaymentStatus::Disputed],
        'disputed' => [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded],
        'cancelled' => [PaymentStatus::Succeeded],
        'refunded' => [],
    ];

    public function can(PaymentStatus $from, PaymentStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value], true);
    }

    /** @throws InvalidTransition */
    public function transition(Payment $payment, PaymentStatus $to): Payment
    {
        if (! $this->can($payment->status, $to)) {
            throw new InvalidTransition($payment->status, $to);
        }

        $payment->forceFill(['status' => $to])->save();

        return $payment;
    }
}
