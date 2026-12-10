<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Jobs\Billing\FulfillOrder;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Services\Billing\ExchangeRates\ExchangeRateService;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;
use App\Services\Billing\Gateways\SafeText;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Subscriptions\DunningService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sağlayıcıdan okunan YETKİLİ ödeme durumunu ödeme/sipariş/defter kayıtlarına uygular. Idempotenttir: aynı durum
 * ikinci kez uygulanırsa hiçbir şey değişmez; geriye dönük (eski) durum yok sayılır. Para hareketi (başarılı ödeme)
 * tutar ve para birimi birebir eşleşmedikçe siparişi ilerletmez, ödemeyi incelemeye alır.
 */
final class PaymentProcessor
{
    public function __construct(
        private readonly MoneyCalculator $money,
        private readonly PaymentStateMachine $states,
        private readonly OrderService $orders,
        private readonly LedgerService $ledger,
        private readonly ExchangeRateService $rates,
        private readonly PaymentMethodRegistrar $methods,
        private readonly BillingNotifier $notifier,
        private readonly DunningService $dunning,
    ) {}

    public function apply(Payment $payment, PaymentSnapshot $snapshot): ApplyResult
    {
        return DB::transaction(function () use ($payment, $snapshot): ApplyResult {
            // Kilit sırası her yerde sipariş -> ödeme (bkz. PaymentLock).
            [$locked, $order] = PaymentLock::acquire($payment);

            if ($snapshot->status === PaymentStatus::Succeeded && ($reason = $this->mismatch($locked, $snapshot)) !== null) {
                return $this->flagForReview($locked, $order, $reason);
            }

            $this->recordReferences($locked, $snapshot);

            // İtirazdaki ödemeyi yalnız `DisputeSettler` sonlandırır; sağlayıcıdan okunan (eski) "başarılı" durumu onu geri çekemez.
            $staleOverDispute = $locked->status === PaymentStatus::Disputed && $snapshot->status === PaymentStatus::Succeeded;

            if ($staleOverDispute || $locked->status === $snapshot->status || ! $this->states->can($locked->status, $snapshot->status)) {
                $locked->forceFill(['last_synced_at' => now()])->save();

                return ApplyResult::unchanged();
            }

            return match ($snapshot->status) {
                PaymentStatus::Succeeded => $this->succeeded($locked, $order, $snapshot),
                PaymentStatus::Failed => $this->failed($locked, $order, $snapshot),
                default => $this->moved($locked, $order, $snapshot),
            };
        });
    }

    /** Tutar veya para birimi ödeme kaydıyla uyuşmuyorsa gerekçe kodu, aksi halde null. */
    private function mismatch(Payment $payment, PaymentSnapshot $snapshot): ?string
    {
        if (strtoupper($snapshot->currency) !== $payment->currency->value) {
            return 'currency_mismatch';
        }

        return $this->money->compare($this->money->round($snapshot->amount, $payment->currency->value), $payment->amount) === 0 ? null : 'amount_mismatch';
    }

    private function flagForReview(Payment $payment, Order $order, string $reason): ApplyResult
    {
        $payment->forceFill(['needs_review' => true, 'review_reason' => $reason, 'last_synced_at' => now()])->save();
        $this->notifier->paymentNeedsReview($payment, $order, $order->total);

        return ApplyResult::review($reason);
    }

    private function recordReferences(Payment $payment, PaymentSnapshot $snapshot): void
    {
        if ($payment->provider_payment_ref === null && $snapshot->providerPaymentReference !== null) {
            $payment->provider_payment_ref = $snapshot->providerPaymentReference;
        }

        if ($payment->provider_session_ref === null && $snapshot->providerSessionReference !== null) {
            $payment->provider_session_ref = $snapshot->providerSessionReference;
        }
    }

    /** Ara durumlar (ek doğrulama, işleniyor, iptal): yalnız durum ilerler. */
    private function moved(Payment $payment, Order $order, PaymentSnapshot $snapshot): ApplyResult
    {
        $payment->forceFill(['last_synced_at' => now()]);
        $this->states->transition($payment, $snapshot->status);

        if ($snapshot->status === PaymentStatus::RequiresAction && $order->type === OrderType::Renewal) {
            $this->dunning->recordFailure($payment, $snapshot->failureCode ?? 'authentication_required');
        }

        return ApplyResult::applied();
    }

    private function failed(Payment $payment, Order $order, PaymentSnapshot $snapshot): ApplyResult
    {
        $payment->forceFill([
            'failure_code' => $snapshot->failureCode,
            'failure_message' => SafeText::clean($snapshot->failureMessage),
            'last_synced_at' => now(),
        ]);
        $this->states->transition($payment, PaymentStatus::Failed);

        if ($order->status === OrderStatus::Pending) {
            $this->orders->markFailed($order);
        }

        if ($order->type === OrderType::Renewal) {
            $this->dunning->recordFailure($payment, $snapshot->failureCode);
        } else {
            $this->notifier->paymentFailed($payment, $order);
        }

        return ApplyResult::applied();
    }

    private function succeeded(Payment $payment, Order $order, PaymentSnapshot $snapshot): ApplyResult
    {
        $paidAt = $snapshot->paidAt ?? CarbonImmutable::now();
        $fx = $this->rates->snapshot($payment->amount, $payment->currency->value, $paidAt);
        $method = $this->methods->register($payment, $snapshot);

        $payment->forceFill([
            'paid_at' => $paidAt,
            'card_brand' => $snapshot->cardBrand,
            'card_last4' => $snapshot->cardLast4,
            'three_ds' => $snapshot->threeDs,
            'fee_amount' => $snapshot->feeAmount,
            'failure_code' => null,
            'failure_message' => null,
            'payment_method_id' => $method === null ? $payment->payment_method_id : $method->id,
            'reporting_currency' => $fx?->currency,
            'fx_rate' => $fx?->rate,
            'reporting_amount' => $fx?->amount,
            'last_synced_at' => now(),
        ]);
        $this->states->transition($payment, PaymentStatus::Succeeded);
        $this->ledger->recordPayment($payment);

        $reason = match (true) {
            in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true) => null,
            $order->status->isPaidOrBeyond() => 'duplicate_payment',
            default => 'late_payment_on_cancelled_order',
        };

        if ($reason !== null) {
            // Para alındı ama sipariş canlandırılmaz: yönetici ya karşılar ya iade eder.
            return $this->flagForReview($payment, $order, $reason);
        }

        $this->orders->markPaid($order, $paidAt);
        DB::afterCommit(fn () => FulfillOrder::dispatch($order->id));

        return ApplyResult::applied();
    }
}
