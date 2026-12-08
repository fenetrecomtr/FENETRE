<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Filament\Resources\Billing\Support\AdminRefunds;
use App\Jobs\Billing\FulfillOrder;
use App\Jobs\Billing\SyncPaymentFromProvider;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:reconcile-pending-payments')]
#[Description('Webhook kaybına karşı sonuçlanmamış ödemeleri sağlayıcıdan sorgular ve ödenmiş ama karşılanmamış siparişleri yeniden dener')]
class ReconcilePendingPayments extends Command
{
    /** Sonuçlanmamış ödemenin sorgulanmaya başlayacağı yaş (dakika). */
    private const STALE_MINUTES = 15;

    /** Bekleyen iadenin yeniden iletilebileceği en geniş yaş (saat): sağlayıcının idempotency anahtarı süresinden kısa. */
    private const REFUND_RESEND_HOURS = 23;

    public function handle(AdminRefunds $refunds): int
    {
        $synced = 0;

        Payment::query()
            ->whereIn('status', [PaymentStatus::Created->value, PaymentStatus::RequiresAction->value, PaymentStatus::Processing->value])
            ->where('created_at', '<=', now()->subMinutes(self::STALE_MINUTES))
            ->where(fn ($query) => $query->whereNotNull('provider_session_ref')->orWhereNotNull('provider_payment_ref'))
            ->each(function (Payment $payment) use (&$synced): void {
                SyncPaymentFromProvider::dispatch($payment->id);
                $synced++;
            });

        $retried = 0;

        Order::query()->where('status', OrderStatus::Paid->value)->whereNull('fulfilled_at')
            ->where('paid_at', '<=', now()->subMinutes(5))
            ->each(function (Order $order) use (&$retried): void {
                FulfillOrder::dispatch($order->id);
                $retried++;
            });

        $resent = 0;

        // Yanıtı alınamayan iadeler: aynı idempotency anahtarıyla yeniden iletilir (Stripe anahtarı 24 saat tutar).
        Refund::query()->where('status', RefundStatus::Pending->value)
            ->where('created_at', '<=', now()->subMinutes(self::STALE_MINUTES))
            ->where('created_at', '>=', now()->subHours(self::REFUND_RESEND_HOURS))
            ->each(function (Refund $refund) use ($refunds, &$resent): void {
                $refunds->resend($refund) && $resent++;
            });

        $this->info(__('billing_gateways.commands.reconciled', ['synced' => $synced, 'fulfilled' => $retried, 'refunds' => $resent]));

        return self::SUCCESS;
    }
}
