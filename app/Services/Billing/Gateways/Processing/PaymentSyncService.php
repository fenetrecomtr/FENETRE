<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Payment;
use App\Services\Billing\Gateways\GatewayRouter;

/** Ödemenin güncel durumunu sağlayıcıdan okuyup uygular (dönüş sayfası, kayıp webhook kurtarma, elle senkron). */
final class PaymentSyncService
{
    /** Sağlayıcıdan sorgulanabilecek, henüz sonuçlanmamış durumlar. */
    private const OPEN = [PaymentStatus::Created, PaymentStatus::RequiresAction, PaymentStatus::Processing];

    public function __construct(private readonly GatewayRouter $gateways, private readonly PaymentProcessor $processor) {}

    /** Ödeme henüz sonuçlanmamış ve sağlayıcıda sorgulanabilir referansa sahip mi? */
    public function canSync(Payment $payment): bool
    {
        return in_array($payment->status, self::OPEN, true) && $this->reference($payment) !== null;
    }

    public function sync(Payment $payment): ApplyResult
    {
        $reference = $this->reference($payment);

        if ($reference === null || ! in_array($payment->status, self::OPEN, true)) {
            return ApplyResult::unchanged();
        }

        $snapshot = $this->gateways->forKey($payment->gateway)->retrievePayment($reference);

        return $this->processor->apply($payment, $snapshot);
    }

    private function reference(Payment $payment): ?string
    {
        return $payment->provider_session_ref ?? $payment->provider_payment_ref;
    }
}
