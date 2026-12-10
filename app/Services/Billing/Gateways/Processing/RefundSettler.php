<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\CancelReason;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Invoicing\InvoiceException;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sağlayıcının DOĞRULADIĞI iadeyi kayıtlara işler (idempotent): iade satırı, kredi notu, defter, ödeme/sipariş durumu ve
 * (istenmişse) yetki geri alma. Yönetici iadeyi önce `pending` satır olarak açar; sağlayıcıda panelden yapılan iade
 * ise burada yeni satır olarak oluşturulur. Toplam iade ödeme tutarını aşamaz.
 */
final class RefundSettler
{
    public function __construct(
        private readonly MoneyCalculator $money,
        private readonly PaymentStateMachine $states,
        private readonly InvoiceService $invoices,
        private readonly LedgerService $ledger,
        private readonly OrderService $orders,
        private readonly EntitlementSync $entitlements,
        private readonly SubscriptionService $subscriptions,
        private readonly BillingNotifier $notifier,
    ) {}

    /** @param  string|null  $refundPublicId  Bizim iade kaydımızın `public_id`'si (sağlayıcıya üst veri olarak gitmişse) */
    public function settle(Payment $payment, string $providerRefundRef, string $amount, RefundStatus $status, ?string $refundPublicId = null): ApplyResult
    {
        return DB::transaction(function () use ($payment, $providerRefundRef, $amount, $status, $refundPublicId): ApplyResult {
            [$locked] = PaymentLock::acquire($payment);
            $refund = $this->find($locked, $providerRefundRef, $refundPublicId);

            if ($refund === null) {
                $others = $this->committed($locked);

                if ($this->money->compare($this->money->add($others, $amount), $locked->amount) > 0) {
                    return ApplyResult::review('refund_exceeds_payment');
                }

                $refund = new Refund;
                $refund->forceFill([
                    'payment_id' => $locked->id,
                    'order_id' => $locked->order_id,
                    'amount' => $amount,
                    'currency' => $locked->currency,
                    'reason' => RefundReason::CustomerRequest,
                    'status' => RefundStatus::Pending,
                    'revoke_entitlements' => false,
                ]);
            }

            $refund->provider_refund_ref ??= $providerRefundRef;

            // Yanıtı alınamadığı için `failed` işaretlenmiş iade sağlayıcıda gerçekte tamamlanmış olabilir: sağlayıcı
            // başarıyı doğruluyorsa satır canlandırılır (kredi notu ve defter yazılır).
            $revived = $refund->status === RefundStatus::Failed && $status === RefundStatus::Succeeded;

            if (($refund->status !== RefundStatus::Pending && ! $revived) || $status === RefundStatus::Pending) {
                $refund->save();

                return ApplyResult::unchanged();
            }

            if ($status === RefundStatus::Failed) {
                $refund->forceFill(['status' => RefundStatus::Failed, 'processed_at' => now()])->save();

                return ApplyResult::applied();
            }

            $refund->forceFill(['status' => RefundStatus::Succeeded, 'processed_at' => CarbonImmutable::now()])->save();
            $this->book($locked, $refund);

            return ApplyResult::applied();
        });
    }

    private function find(Payment $payment, string $ref, ?string $publicId): ?Refund
    {
        return Refund::query()->where('payment_id', $payment->id)
            ->where(fn ($query) => $query->where('provider_refund_ref', $ref)->when($publicId !== null, fn ($q) => $q->orWhere('public_id', $publicId)))
            ->lockForUpdate()->first();
    }

    /** Başarılı ve bekleyen iadelerin toplamı. */
    private function committed(Payment $payment): string
    {
        return $this->money->sum(array_values($payment->refunds()->whereIn('status', [RefundStatus::Succeeded->value, RefundStatus::Pending->value])->get()->map(fn (Refund $refund): string => $refund->amount)->all()));
    }

    /** Başarılı iadenin kredi notu, defter, ödeme/sipariş durumu ve yetki etkilerini yazar. */
    private function book(Payment $payment, Refund $refund): void
    {
        $order = $refund->order()->firstOrFail();
        $invoice = Invoice::query()->where('order_id', $order->id)->where('series', InvoiceSeries::Invoice->value)->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Paid->value])->first();
        $creditNoteNumber = null;

        if ($invoice !== null && $refund->credit_note_id === null) {
            try {
                $creditNoteNumber = $this->invoices->issueCreditNote($invoice, $refund->amount, $refund)->number;
            } catch (InvoiceException $exception) {
                // İade yine defterlenir (para sağlayıcıda iade edildi); kredi notu eksik kalırsa yönetici görsün diye günlüğe yazılır.
                Log::warning('billing.refund_credit_note_skipped', ['refund' => $refund->public_id, 'invoice' => $invoice->public_id, 'reason' => $exception->getMessage()]);
            }
        }

        $this->ledger->recordRefund($refund->refresh());

        $refunded = $this->money->sum(array_values($payment->refunds()->where('status', RefundStatus::Succeeded->value)->get()->map(fn (Refund $item): string => $item->amount)->all()));
        $target = $this->money->compare($refunded, $payment->amount) >= 0 ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;

        if ($payment->status !== $target && $this->states->can($payment->status, $target)) {
            $this->states->transition($payment, $target);
        }

        $this->orders->syncRefundStatus($order);

        if ($refund->revoke_entitlements) {
            $this->entitlements->revokeForOrder($order, 'refund');
            $subscription = $order->subscription_id === null ? null : $order->subscription;

            if ($subscription !== null && $subscription->status->isLive()) {
                $this->subscriptions->cancel($subscription, CancelReason::Refund, false);
            }
        }

        $this->notifier->paymentRefunded($payment, $order, $refund->amount, $creditNoteNumber);
    }
}
