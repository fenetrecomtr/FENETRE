<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Jobs\Billing\FulfillOrder;
use App\Jobs\Billing\SyncPaymentFromProvider;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Refunds\AdminRefunds;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use LogicException;

#[Signature('billing:reconcile-pending-payments')]
#[Description('Webhook kaybına karşı sonuçlanmamış ödemeleri sağlayıcıdan sorgular ve ödenmiş ama karşılanmamış siparişleri yeniden dener')]
class ReconcilePendingPayments extends Command
{
    /** Sonuçlanmamış ödemenin sorgulanmaya başlayacağı yaş (dakika). */
    private const STALE_MINUTES = 15;

    /** Bekleyen iadenin yeniden iletilebileceği en geniş yaş (saat): sağlayıcının idempotency anahtarı süresinden kısa. */
    private const REFUND_RESEND_HOURS = 23;

    /** Sonuçlanmamış ödeme ve karşılanmamış siparişin uzlaştırmada izleneceği en geniş yaş (gün); sonrası sonsuz yeniden denemeye düşmesin. */
    private const MAX_AGE_DAYS = 7;

    /** Sağlayıcıda doğrulanamayan bekleyen iadenin ödemeye işlenen inceleme nedeni. */
    private const REFUND_REVIEW_REASON = 'refund_unconfirmed';

    public function handle(AdminRefunds $refunds, BillingNotifier $notifier): int
    {
        $synced = 0;

        Payment::query()
            ->whereIn('status', [PaymentStatus::Created->value, PaymentStatus::RequiresAction->value, PaymentStatus::Processing->value])
            ->where('created_at', '<=', now()->subMinutes(self::STALE_MINUTES))
            ->where('created_at', '>=', now()->subDays(self::MAX_AGE_DAYS))
            ->where('needs_review', false)
            ->where(fn ($query) => $query->whereNotNull('provider_session_ref')->orWhereNotNull('provider_payment_ref'))
            ->each(function (Payment $payment) use (&$synced): void {
                SyncPaymentFromProvider::dispatch($payment->id);
                $synced++;
            });

        $retried = 0;

        Order::query()->where('status', OrderStatus::Paid->value)->whereNull('fulfilled_at')
            ->where('paid_at', '<=', now()->subMinutes(5))
            ->where('paid_at', '>=', now()->subDays(self::MAX_AGE_DAYS))
            ->each(function (Order $order) use (&$retried): void {
                FulfillOrder::dispatch($order->id);
                $retried++;
            });

        $resent = 0;

        // Yanıtı alınamayan iadeler: aynı idempotency anahtarıyla yeniden iletilir (Stripe anahtarı 24 saat tutar).
        // Yeniden iletilemeyenler (anahtarı tekilleştirmeyen sürücü ya da süresi dolmuş anahtar) yöneticiye bir kez bildirilir.
        Refund::query()->where('status', RefundStatus::Pending->value)
            ->where('created_at', '<=', now()->subMinutes(self::STALE_MINUTES))
            ->each(function (Refund $refund) use ($refunds, $notifier, &$resent): void {
                if ($refund->created_at >= now()->subHours(self::REFUND_RESEND_HOURS) && $this->resend($refunds, $refund)) {
                    $resent++;

                    return;
                }

                $this->flagUnconfirmed($refund, $notifier);
            });

        $this->info(__('billing_gateways.commands.reconciled', ['synced' => $synced, 'fulfilled' => $retried, 'refunds' => $resent]));

        return self::SUCCESS;
    }

    /** İadeyi yeniden iletir; tek hatalı kayıt (ör. canlı olmayan modda canlı anahtar) turun kalanını durdurmaz. */
    private function resend(AdminRefunds $refunds, Refund $refund): bool
    {
        try {
            return $refunds->resend($refund);
        } catch (LogicException $exception) {
            report($exception);

            return false;
        }
    }

    /** Doğrulanamayan iadeyi ödeme üzerinde inceleme olarak işaretler ve yöneticiye bildirir (tekrar işaretlenmez). */
    private function flagUnconfirmed(Refund $refund, BillingNotifier $notifier): void
    {
        $payment = $refund->payment()->first();

        if ($payment === null || ($payment->needs_review && $payment->review_reason === self::REFUND_REVIEW_REASON)) {
            return;
        }

        $payment->forceFill(['needs_review' => true, 'review_reason' => self::REFUND_REVIEW_REASON])->save();

        $order = $payment->order()->first();

        if ($order !== null) {
            $notifier->paymentNeedsReview($payment, $order, $order->total);
        }
    }
}
