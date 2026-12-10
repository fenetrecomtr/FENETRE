<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ödeme itirazı (chargeback) yaşam döngüsü: açılınca yetki askıya alınır, kazanılırsa geri açılır, kaybedilirse
 * tutar defterde geri borçlanır ve abonelik kapanır. Aynı sağlayıcı itirazı ikinci kez yeni satır açmaz.
 */
final class DisputeSettler
{
    public function __construct(
        private readonly PaymentStateMachine $states,
        private readonly LedgerService $ledger,
        private readonly EntitlementSync $entitlements,
        private readonly SubscriptionService $subscriptions,
    ) {}

    /** @param  array<string, mixed>  $data  `ref`, `status`, `reason`, `amount`, `currency`, `evidence_due_at` (sağlayıcıdan bağımsız) */
    public function settle(Payment $payment, array $data): ApplyResult
    {
        return DB::transaction(function () use ($payment, $data): ApplyResult {
            [$locked] = PaymentLock::acquire($payment);
            $status = $this->status((string) ($data['status'] ?? ''));
            $dispute = PaymentDispute::query()->where('gateway', $locked->gateway->value)->where('provider_dispute_ref', $data['ref'])->lockForUpdate()->first();

            if ($dispute === null) {
                $dispute = new PaymentDispute;
                $dispute->forceFill([
                    'payment_id' => $locked->id,
                    'gateway' => $locked->gateway,
                    'provider_dispute_ref' => $data['ref'],
                    'status' => DisputeStatus::NeedsResponse,
                    'reason' => $data['reason'] ?? null,
                    'amount' => $data['amount'] ?? $locked->amount,
                    'currency' => $locked->currency,
                    'evidence_due_at' => isset($data['evidence_due_at']) ? CarbonImmutable::parse($data['evidence_due_at']) : null,
                    'opened_at' => CarbonImmutable::now(),
                ])->save();

                $this->suspend($locked);
            }

            if ($dispute->status === $status || in_array($dispute->status, [DisputeStatus::Won, DisputeStatus::Lost, DisputeStatus::Closed], true)) {
                return ApplyResult::unchanged();
            }

            $dispute->forceFill(['status' => $status] + (in_array($status, [DisputeStatus::Won, DisputeStatus::Lost, DisputeStatus::Closed], true) ? ['closed_at' => now()] : []))->save();

            match ($status) {
                DisputeStatus::Won => $this->won($locked),
                DisputeStatus::Lost => $this->lost($locked, $dispute),
                default => null,
            };

            return ApplyResult::applied();
        });
    }

    /** Sağlayıcı itiraz durumunu bizim durumlarımıza eşler. */
    private function status(string $provider): DisputeStatus
    {
        return match (true) {
            // Soruşturma chargeback'e dönüşmeden kapandı: para çekilmedi, lehe sonuç sayılır.
            in_array($provider, ['won', 'warning_closed'], true) => DisputeStatus::Won,
            $provider === 'lost' => DisputeStatus::Lost,
            in_array($provider, ['under_review', 'warning_under_review'], true) => DisputeStatus::UnderReview,
            in_array($provider, ['charge_refunded', 'closed'], true) => DisputeStatus::Closed,
            default => DisputeStatus::NeedsResponse,
        };
    }

    private function suspend(Payment $payment): void
    {
        if ($this->states->can($payment->status, PaymentStatus::Disputed)) {
            $this->states->transition($payment, PaymentStatus::Disputed);
        }

        $this->entitlements->revokeForOrder($payment->order()->firstOrFail(), 'dispute');
    }

    private function won(Payment $payment): void
    {
        $order = $payment->order()->firstOrFail();

        // İtiraz öncesi iade durumu korunur: kısmen/tamamen iade almış ödeme "başarılı"ya geri dönmez.
        if ($payment->status === PaymentStatus::Disputed) {
            $this->states->transition($payment, match ($order->status) {
                OrderStatus::Refunded => PaymentStatus::Refunded,
                OrderStatus::PartiallyRefunded => PaymentStatus::PartiallyRefunded,
                default => PaymentStatus::Succeeded,
            });
        }

        // İade edilmiş siparişin yetkileri itiraz kazanılsa da geri açılmaz.
        if (! in_array($order->status, [OrderStatus::Refunded, OrderStatus::PartiallyRefunded, OrderStatus::Cancelled], true)) {
            $this->entitlements->restoreForOrder($order);
        }
    }

    private function lost(Payment $payment, PaymentDispute $dispute): void
    {
        $this->ledger->recordChargeback($dispute);

        if ($payment->status === PaymentStatus::Disputed) {
            $this->states->transition($payment, PaymentStatus::Refunded);
        }

        $subscription = $payment->order()->firstOrFail()->subscription;

        if ($subscription !== null && $subscription->status->isLive()) {
            $this->subscriptions->cancel($subscription, CancelReason::Chargeback, false);
        }
    }
}
