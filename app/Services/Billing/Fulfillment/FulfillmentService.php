<?php

namespace App\Services\Billing\Fulfillment;

use App\Enums\Billing\GrantSource;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Enums\Licensing\LicenseStatus;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Models\License;
use App\Services\Billing\Fulfillment\Events\OrderFulfilled;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Licensing\LicenseIssuer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Ödenmiş siparişi karşılar: lisans/abonelik/yetki yazımı, fatura ve sipariş durumu. IDEMPOTENTTİR — sipariş
 * kilitli okunur, karşılanmışsa hiçbir şey yapılmaz; yeniden çalıştırma aynı sonucu verir (yetki yazımları upsert).
 * Yetki mantığı `EntitlementSync`, abonelik mantığı `SubscriptionService`'tedir; buradaki iş sıralamadır. Farkı eskimiş plan
 * değişikliği karşılanmaz, ödemesi incelemeye alınır.
 */
final class FulfillmentService
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly SubscriptionService $subscriptions,
        private readonly EntitlementSync $entitlements,
        private readonly LicenseIssuer $licenses,
        private readonly InvoiceService $invoices,
        private readonly ModuleRequestLinker $requests,
        private readonly BillingNotifier $notifier,
        private readonly GatewayRouter $gateways,
    ) {}

    /** @throws FulfillmentFailed */
    public function fulfill(Order $order): Order
    {
        $fulfilled = DB::transaction(function () use ($order): ?Order {
            $locked = Order::query()->lockForUpdate()->with(['items', 'customer'])->findOrFail($order->id);

            if ($locked->fulfilled_at !== null || in_array($locked->status, [OrderStatus::Fulfilled, OrderStatus::Refunded, OrderStatus::PartiallyRefunded], true)) {
                return null;
            }

            if ($locked->status !== OrderStatus::Paid) {
                throw new FulfillmentFailed('Yalnız ödenmiş sipariş karşılanır (durum: '.$locked->status->value.').');
            }

            $payment = $locked->payments()->where('status', PaymentStatus::Succeeded->value)->latest('paid_at')->first();

            if ($payment === null && ! $this->isFree($locked)) {
                throw new FulfillmentFailed('Siparişin başarılı ödemesi yok.');
            }

            if ($locked->type === OrderType::PlanChange && $this->subscriptions->isStalePlanChange($locked)) {
                $this->holdForReview($locked, $payment, 'stale_plan_change');

                return null;
            }

            $licenseId = match ($locked->type) {
                OrderType::Renewal => $this->renew($locked),
                OrderType::AddModule, OrderType::PlanChange => $this->change($locked),
                default => $this->open($locked, $payment),
            };

            $invoiceNumber = $this->settleInvoice($locked, $payment);
            $this->requests->grant($locked, $licenseId);
            $this->orders->markFulfilled($locked);
            $locked->items->each(fn (OrderItem $item) => $item->fulfilled_at === null ? $item->forceFill(['fulfilled_at' => now()])->save() : null);

            DB::afterCommit(fn () => $this->announce($locked, $payment, $invoiceNumber));

            return $locked;
        });

        if ($fulfilled !== null) {
            event(new OrderFulfilled($fulfilled));
        }

        return $fulfilled ?? $order->refresh();
    }

    /**
     * Karşılanması yanlış sonuç doğuracak ödenmiş sipariş yetkiye ve aboneliğe dokunmadan bekletilir: ödeme incelemeye
     * alınır, yöneticiye bir kez bildirilir. Yinelenen çağrılar hiçbir şey değiştirmez.
     */
    private function holdForReview(Order $order, ?Payment $payment, string $reason): void
    {
        Log::warning('billing.fulfillment_held', ['order' => $order->public_id, 'reason' => $reason]);

        if ($payment === null || $payment->needs_review) {
            return;
        }

        $payment->forceFill(['needs_review' => true, 'review_reason' => $reason])->save();
        DB::afterCommit(fn () => $this->notifier->paymentNeedsReview($payment, $order, $order->total));
    }

    /** Yeni satın alma / tek seferlik / elle sipariş: lisans (yeni ya da deneme) + abonelik ya da kalıcı yetki. */
    private function open(Order $order, ?Payment $payment): int
    {
        $planItem = $order->items->firstWhere('kind', ItemKind::Plan);
        $trial = $order->subscription_id === null ? null : Subscription::query()->find($order->subscription_id);
        $trial = $trial?->status === SubscriptionStatus::Trialing ? $trial : null;
        $oneTime = $order->items->first()?->billing_period === BillingPeriod::OneTime;

        if ($planItem === null && $trial === null && $order->license_id === null) {
            throw new FulfillmentFailed('Sipariş plan kalemi içermiyor ve mevcut lisansa bağlı değil.');
        }

        $license = $trial !== null && $trial->license_id !== null ? License::query()->findOrFail($trial->license_id) : ($order->license_id === null ? $this->issue($order, $planItem, $oneTime) : License::query()->findOrFail($order->license_id));

        if ($oneTime) {
            $order->forceFill(['license_id' => $license->id])->save();
            $this->grantPermanently($order, $license);

            return $license->id;
        }

        $subscription = $this->subscriptions->openFromOrder($order, $license, $payment?->paymentMethod, $payment === null ? $this->gateways->keyForCurrency($order->currency->value) : $payment->gateway, $trial);
        $this->entitlements->syncSubscription($subscription);

        return $license->id;
    }

    /** Ek modül / plan değişikliği: kalemler aboneliğe eklenir, yetki yeniden yazılır. */
    private function change(Order $order): int
    {
        $subscription = $order->subscription_id === null ? null : Subscription::query()->find($order->subscription_id);

        if ($subscription === null) {
            $license = License::query()->findOrFail($order->license_id ?? throw new FulfillmentFailed('Sipariş ne aboneliğe ne lisansa bağlı.'));
            $this->grantPermanently($order, $license, $order->period_end === null ? null : CarbonImmutable::make($order->period_end)?->addDays((int) config('billing.entitlement_grace_days')));

            return $license->id;
        }

        $this->subscriptions->addItems($subscription, $order->load('items'));
        $this->entitlements->syncSubscription($subscription);

        return (int) $subscription->license_id;
    }

    /** Yenileme: dönem ilerler, yetki uzar, borç durumu temizlenir. */
    private function renew(Order $order): int
    {
        $subscription = Subscription::query()->lockForUpdate()->findOrFail($order->subscription_id);
        $this->subscriptions->advance($subscription, $order);
        $this->entitlements->syncSubscription($subscription);

        return (int) $subscription->license_id;
    }

    private function issue(Order $order, ?OrderItem $planItem, bool $oneTime): License
    {
        $license = $this->licenses->issue($order->customer, $planItem->plan, [
            'source' => GrantSource::Purchase,
            'expires_at' => $oneTime ? null : $order->period_end,
        ]);

        $order->forceFill(['license_id' => $license->id])->save();

        return $license;
    }

    /** Tek seferlik/aboneliksiz modül kalemlerini verilen bitişle (null = kalıcı) yazar. */
    private function grantPermanently(Order $order, License $license, ?CarbonInterface $expiresAt = null): void
    {
        $order->items->where('kind', ItemKind::Module)->each(
            fn (OrderItem $item) => $this->entitlements->grantModule($license, $item->module, $expiresAt, null, $item->id, 'order'),
        );

        if ($license->status === LicenseStatus::Suspended) {
            $this->entitlements->restoreForOrder($order);
        }
    }

    /** Faturayı keser (yenilemede önceden kesilmiş olabilir) ve ödenmiş işaretler; fatura numarasını döndürür. */
    private function settleInvoice(Order $order, ?Payment $payment): ?string
    {
        if ($this->isFree($order) || $payment === null) {
            return null;
        }

        $invoice = $this->invoices->issueForOrder($order);

        if ($invoice->status === InvoiceStatus::Issued) {
            $invoice = $this->invoices->markPaid($invoice, $payment->paid_at);
        }

        $payment->forceFill(['invoice_id' => $invoice->id])->save();

        return $invoice->number;
    }

    private function isFree(Order $order): bool
    {
        return $order->total === '0.0000';
    }

    private function announce(Order $order, ?Payment $payment, ?string $invoiceNumber): void
    {
        if ($payment === null) {
            return;
        }

        if ($order->type === OrderType::Renewal && $order->subscription !== null) {
            $this->notifier->renewed($order->subscription->refresh(), $this->subscriptions->planName($order->subscription), $payment->amount.' '.$payment->currency->value);

            return;
        }

        $this->notifier->paymentSucceeded($payment, $order, $invoiceNumber);
    }
}
