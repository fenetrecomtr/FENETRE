<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\DisputeStatus;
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
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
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
            str_contains($provider, 'won') => DisputeStatus::Won,
            str_contains($provider, 'lost') => DisputeStatus::Lost,
            str_contains($provider, 'review') => DisputeStatus::UnderReview,
            str_contains($provider, 'closed'), str_contains($provider, 'refunded') => DisputeStatus::Closed,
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
        if ($payment->status === PaymentStatus::Disputed) {
            $this->states->transition($payment, PaymentStatus::Succeeded);
        }

        $this->entitlements->restoreForOrder($payment->order()->firstOrFail());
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
