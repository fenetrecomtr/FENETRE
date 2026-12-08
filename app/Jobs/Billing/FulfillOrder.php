<?php

namespace App\Jobs\Billing;

use App\Models\Billing\Order;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Fulfillment\FulfillmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ödenmiş siparişi karşılar. Servis idempotenttir (yinelenen iş zararsız). Tüm denemeler tükenirse para alınmış
 * ama yetki verilememiştir: ödeme incelemeye alınır ve yöneticiye bildirilir; `billing:reconcile-pending-payments` yeniden dener.
 */
class FulfillOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $orderId)
    {
        $this->onQueue((string) config('comms.queues.critical'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(FulfillmentService $fulfillment): void
    {
        $fulfillment->fulfill(Order::query()->findOrFail($this->orderId));
    }

    public function failed(Throwable $exception): void
    {
        Log::error('billing.fulfillment_failed', ['order_id' => $this->orderId, 'error' => $exception->getMessage()]);

        $order = Order::query()->find($this->orderId);
        $payment = $order?->payments()->where('status', 'succeeded')->latest('paid_at')->first();

        if ($order === null || $payment === null) {
            return;
        }

        $payment->forceFill(['needs_review' => true, 'review_reason' => 'fulfillment_failed'])->save();
        app(BillingNotifier::class)->paymentNeedsReview($payment, $order, $order->total);
    }
}
