<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentMethodStatus;
use App\Enums\Billing\ReminderKind;
use App\Enums\Billing\SubscriptionStatus;
use App\Jobs\Billing\ChargeRenewal;
use App\Jobs\Billing\FulfillOrder;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Yenileme zamanlayıcısının iş mantığı:
 *  1. dönem sonu gelen ve iptali istenmiş abonelikler sonlanır (yenileme yok),
 *  2. `next_invoice_at` gelen aboneliğe yenileme siparişi + fatura + ön bildirim üretilir (dondurulmuş fiyat),
 *  3. dönem sonu gelen abonelikte kayıtlı yöntemle çekim kuyruğa verilir; yöntem yoksa abonelik `past_due` olur.
 * Her adım tekrar çalıştırılabilir (aynı dönem için ikinci sipariş/çekim/hatırlatma oluşmaz).
 */
final class RenewalService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly OrderService $orders,
        private readonly InvoiceService $invoices,
        private readonly PaymentRecorder $recorder,
        private readonly ReminderService $reminders,
        private readonly DunningService $dunning,
        private readonly BillingNotifier $notifier,
        private readonly SubscriptionClock $clock,
    ) {}

    /** @return array{ended: int, invoiced: int, charged: int, past_due: int} */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['ended' => 0, 'invoiced' => 0, 'charged' => 0, 'past_due' => 0];

        Subscription::query()->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value])
            ->where('cancel_at_period_end', true)->where('current_period_end', '<=', $now)
            ->eachById(function (Subscription $subscription) use (&$result): void {
                $this->subscriptions->expire($subscription);
                $result['ended']++;
            });

        Subscription::query()->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value])
            ->where('cancel_at_period_end', false)->whereNotNull('next_invoice_at')->where('next_invoice_at', '<=', $now)
            ->eachById(function (Subscription $subscription) use (&$result): void {
                $this->prepare($subscription);
                $result['invoiced']++;
            });

        Subscription::query()->where('status', SubscriptionStatus::Active->value)
            ->where('cancel_at_period_end', false)->where('current_period_end', '<=', $now)
            ->eachById(function (Subscription $subscription) use (&$result): void {
                $result[$this->collect($subscription) ? 'charged' : 'past_due']++;
            });

        return $result;
    }

    /**
     * Bir sonraki dönem için yenileme siparişi + fatura üretir (yoksa). Fiyat dondurulmuş birim fiyattır
     * (geçerli bekleyen yeniden fiyatlama dahil); kupon sayacı varsa uygulanır.
     */
    public function prepare(Subscription $subscription): Order
    {
        return DB::transaction(function () use ($subscription): Order {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $existing = $this->openRenewal($locked);

            if ($existing !== null) {
                return $existing;
            }

            $order = $this->placeRenewal($locked);
            $order->forceFill(['expires_at' => $locked->current_period_end->addDays((int) config('billing.dunning.cancel_after_days'))])->save();
            $locked->forceFill(['next_invoice_at' => null])->save();

            if ($order->total === '0.0000') {
                $this->orders->markPaid($order);
                DB::afterCommit(fn () => FulfillOrder::dispatch($order->id));

                return $order;
            }

            $invoice = $this->invoices->issueForOrder($order, $locked->current_period_end);

            if ($this->reminders->claim($locked, ReminderKind::RenewalUpcoming, 0, $invoice->id)) {
                $this->notifier->renewalUpcoming($locked, $this->subscriptions->planName($locked, $locked->current_period_end), $order->total.' '.$order->currency->value);
            }

            return $order;
        });
    }

    /**
     * Dönem sonu gelmiş aboneliğin ödemesini başlatır.
     *
     * @return bool Çekim kuyruğa verildiyse true; kartsız/faturalı abonelik `past_due` yapıldıysa false
     */
    public function collect(Subscription $subscription): bool
    {
        $order = $this->openRenewal($subscription) ?? $this->prepare($subscription);

        if ($order->status === OrderStatus::Paid || $order->payments()->exists()) {
            return true;
        }

        $method = $subscription->defaultPaymentMethod;
        $chargeable = $subscription->collection_method === CollectionMethod::ChargeAutomatically
            && $method !== null && $method->status === PaymentMethodStatus::Active && ! $this->expired($method->exp_year, $method->exp_month);

        if (! $chargeable) {
            $this->dunning->markPastDue($subscription, $order->total.' '.$order->currency->value);

            return false;
        }

        // Sipariş satırı kilitlenir: dunning ya da webhook işçisiyle eşzamanlı tetiklenmede aynı siparişe ikinci ödeme açılamaz.
        $payment = DB::transaction(function () use ($order, $subscription, $method): ?Payment {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === OrderStatus::Paid || $locked->payments()->exists()) {
                return null;
            }

            return $this->recorder->open($locked, PaymentKind::RenewalAuto, $subscription->gateway, $method);
        });

        if ($payment !== null) {
            ChargeRenewal::dispatch($payment->id)->afterCommit();
        }

        return true;
    }

    /** Dönem için ödenmemiş (bekleyen/başarısız) yenileme siparişi. */
    private function openRenewal(Subscription $subscription): ?Order
    {
        return Order::query()
            ->where('subscription_id', $subscription->id)->where('type', OrderType::Renewal->value)
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value, OrderStatus::Paid->value])
            ->where('period_start', $subscription->current_period_end)
            ->latest('id')->first();
    }

    private function placeRenewal(Subscription $subscription): Order
    {
        $items = array_values($subscription->items()->where('status', ItemStatus::Active->value)->get()
            ->filter(fn (SubscriptionItem $item): bool => $item->added_at->lte($subscription->current_period_end))
            ->map(fn (SubscriptionItem $item): QuoteItem => $this->quoteItem($item, $subscription->current_period_end))->all());

        // Yenileme bir "tam dönem" orantısıdır: dönem sınırları sipariş/kalem dönemini doğru yazar, bedel birim fiyattır.
        $end = $this->clock->nextPeriodEnd($subscription);
        $window = new ProrationWindow($subscription->current_period_end, $end, $subscription->current_period_end);
        $coupon = $subscription->coupon_id !== null && ($subscription->coupon_cycles_remaining === null || $subscription->coupon_cycles_remaining > 0)
            ? $subscription->coupon?->code : null;

        $request = fn (?string $code): PlaceOrderRequest => new PlaceOrderRequest(
            $subscription->customer, $subscription->currency->value, $subscription->billing_period, $items,
            OrderType::Renewal, OrderSource::Renewal, $code, $subscription, $window,
        );

        try {
            return $this->orders->place($request($coupon));
        } catch (CouponRejected $exception) {
            Log::warning('billing.renewal_coupon_rejected', ['subscription' => $subscription->public_id, 'reason' => $exception->getMessage()]);

            return $this->orders->place($request(null));
        }
    }

    private function quoteItem(SubscriptionItem $item, CarbonImmutable $renewalStart): QuoteItem
    {
        $amount = $item->pending_unit_amount !== null && $item->pending_effective_at !== null && $item->pending_effective_at->lte($renewalStart)
            ? $item->pending_unit_amount
            : $item->unit_amount;

        return $item->kind === ItemKind::Plan ? QuoteItem::plan((int) $item->plan_id, $amount) : QuoteItem::module((int) $item->module_id, $amount);
    }

    private function expired(?int $year, ?int $month): bool
    {
        return $year !== null && $month !== null && CarbonImmutable::create($year, $month, 1)->endOfMonth()->isPast();
    }
}
