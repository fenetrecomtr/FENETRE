<?php

namespace App\Services\Billing\Subscriptions;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\CancelReason;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\License;
use App\Models\Module;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use App\Services\Billing\Coupons\CouponService;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Invoicing\InvoiceException;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Abonelik yaşam döngüsü: açma, dönem ilerletme, kalem ekleme/kaldırma, plan değişikliği, iptal ve devam ettirme.
 * Para ve yetki yazımı başka servislerdedir (`OrderService`, `EntitlementSync`); burada abonelik kaydı ve kalemleri değişir.
 */
final class SubscriptionService
{
    /** Abonelik başına plan değişikliği kilidinin azami tutulma ve beklenme süreleri (saniye). */
    private const CHANGE_LOCK_SECONDS = 60;

    private const CHANGE_LOCK_WAIT_SECONDS = 10;

    public function __construct(
        private readonly SubscriptionClock $clock,
        private readonly OrderService $orders,
        private readonly InvoiceService $invoices,
        private readonly CouponService $coupons,
        private readonly MoneyCalculator $money,
        private readonly BillingNotifier $notifier,
        private readonly EntitlementSync $entitlements,
    ) {}

    /**
     * Ödenen siparişten abonelik açar (ya da denemedeki aboneliği ücretliye çevirir). Dönem sipariş döneminden alınır;
     * kalemler sipariş anındaki dondurulmuş net birim fiyatla yazılır, kupon anlık görüntüsü aboneliğe geçer.
     */
    public function openFromOrder(Order $order, License $license, ?PaymentMethod $method, GatewayKey $gateway, ?Subscription $trial = null): Subscription
    {
        return DB::transaction(function () use ($order, $license, $method, $gateway, $trial): Subscription {
            $items = $order->items;
            $period = $items->first()->billing_period;
            $start = $order->period_start ?? CarbonImmutable::now();
            $end = $this->clock->firstPeriodEnd($start, $period);

            $subscription = $trial ?? new Subscription;
            $subscription->forceFill([
                'customer_id' => $order->customer_id,
                'license_id' => $license->id,
                'currency' => $order->currency,
                'billing_period' => $period,
                'status' => SubscriptionStatus::Active,
                'collection_method' => $method === null ? CollectionMethod::SendInvoice : CollectionMethod::ChargeAutomatically,
                'gateway' => $gateway,
                'default_payment_method_id' => $method?->id,
                'started_at' => $start,
                'trial_ends_at' => $trial?->trial_ends_at,
                'current_period_start' => $start,
                'current_period_end' => $end,
                'next_invoice_at' => $this->clock->nextInvoiceAt($end, $period),
                'coupon_id' => $order->coupon_id,
                'coupon_cycles_remaining' => $this->cyclesAfterFirst($order),
                'renewal_attempts' => 0,
                'past_due_since' => null,
            ])->save();

            if ($trial !== null) {
                $trial->items()->where('status', '!=', ItemStatus::Removed->value)->get()->each(
                    fn (SubscriptionItem $item) => $item->forceFill(['status' => ItemStatus::Removed, 'removed_at' => $start, 'removal_reason' => 'trial_converted'])->save(),
                );
            }

            $this->addItems($subscription, $order);

            $order->forceFill(['subscription_id' => $subscription->id, 'license_id' => $license->id])->save();

            return $subscription;
        });
    }

    /** Sipariş kalemlerini abonelik kalemi olarak ekler (modül ekleme / plan değişikliği / ilk açılış). */
    public function addItems(Subscription $subscription, Order $order): void
    {
        foreach ($order->items as $orderItem) {
            $existing = $subscription->items()->where('status', '!=', ItemStatus::Removed->value)
                ->where('kind', $orderItem->kind->value)->where('plan_id', $orderItem->plan_id)->where('module_id', $orderItem->module_id)->first();

            $replacesPlan = $order->type === OrderType::PlanChange && $orderItem->kind === ItemKind::Plan;

            // Planlanmış (henüz başlamamış) kalem yükseltmenin karşılığı sayılmaz; aşağıda yerini yenisi alır.
            if ($existing !== null && ! ($replacesPlan && $existing->added_at->isFuture())) {
                $this->linkOrderItem($orderItem, $existing);

                continue;
            }

            $unit = $orderItem->unit_amount;

            if ($replacesPlan) {
                $unit = $this->replacePlanItem($subscription, $orderItem->unit_amount);
            }

            $item = new SubscriptionItem;
            $item->forceFill([
                'subscription_id' => $subscription->id,
                'kind' => $orderItem->kind,
                'plan_id' => $orderItem->plan_id,
                'module_id' => $orderItem->module_id,
                'quantity' => 1,
                'unit_amount' => $unit,
                'status' => ItemStatus::Active,
                'added_at' => CarbonImmutable::now(),
                'order_item_id' => $orderItem->id,
            ])->save();

            $this->linkOrderItem($orderItem, $item);
        }
    }

    /**
     * Ödenen yenileme sonrası dönemi ilerletir: planlı kaldırmalar uygulanır, bekleyen fiyatlar yürürlüğe girer,
     * kupon sayacı düşer, borç durumu temizlenir ve bir sonraki fatura zamanı kurulur.
     */
    public function advance(Subscription $subscription, Order $order): Subscription
    {
        return DB::transaction(function () use ($subscription, $order): Subscription {
            $start = $subscription->current_period_end;
            $end = $this->clock->nextPeriodEnd($subscription);

            foreach ($subscription->items()->where('status', '!=', ItemStatus::Removed->value)->get() as $item) {
                if ($item->status === ItemStatus::ScheduledRemoval && ($item->removal_at === null || CarbonImmutable::make($item->removal_at)?->lte($start) === true)) {
                    $item->forceFill(['status' => ItemStatus::Removed, 'removed_at' => $start, 'removal_reason' => 'period_end'])->save();

                    continue;
                }

                if ($item->pending_unit_amount !== null && $item->pending_effective_at !== null && $item->pending_effective_at->lte($start)) {
                    $item->forceFill(['unit_amount' => $item->pending_unit_amount, 'pending_unit_amount' => null, 'pending_effective_at' => null])->save();
                }
            }

            $cycles = $subscription->coupon_cycles_remaining;

            $subscription->forceFill([
                'status' => SubscriptionStatus::Active,
                'current_period_start' => $start,
                'current_period_end' => $end,
                'next_invoice_at' => $this->clock->nextInvoiceAt($end, $subscription->billing_period),
                'renewal_attempts' => 0,
                'past_due_since' => null,
                'last_failure_code' => null,
                'coupon_cycles_remaining' => $order->coupon_id !== null && $cycles !== null ? max($cycles - 1, 0) : $cycles,
            ])->save();

            return $subscription;
        });
    }

    /**
     * Modülü dönem ortasında ekler: orantılı bedelle `add_module` siparişi yerleştirir (ödeme alınınca karşılanır).
     *
     * @throws SubscriptionChangeRejected
     */
    public function placeAddModuleOrder(Subscription $subscription, Module $module, ?string $couponCode = null): Order
    {
        $this->assertLive($subscription);

        $present = $subscription->items()->where('kind', ItemKind::Module->value)->where('module_id', $module->id)->where('status', '!=', ItemStatus::Removed->value)->exists();

        if ($present) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.module_present');
        }

        return $this->orders->place(new PlaceOrderRequest(
            $subscription->customer, $subscription->currency->value, $subscription->billing_period, [QuoteItem::module($module->id)],
            OrderType::AddModule, OrderSource::Checkout, $couponCode, $subscription, $this->window($subscription),
        ));
    }

    /** Modülü dönem sonunda kaldırmak üzere işaretler (iade/alacak yok). */
    public function scheduleModuleRemoval(SubscriptionItem $item): SubscriptionItem
    {
        if ($item->kind !== ItemKind::Module || $item->status !== ItemStatus::Active) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.module_not_removable');
        }

        $item->forceFill(['status' => ItemStatus::ScheduledRemoval, 'removal_at' => $item->subscription->current_period_end])->save();

        return $item;
    }

    /**
     * Plan değişikliğinin sonucu (yazma yok). Karşılaştırma her zaman BUGÜN yürürlükteki planla yapılır; daha önce planlanmış
     * değişiklik varsa yeni seçim onun yerine geçer, yürürlükteki planın seçilmesi ise ondan vazgeçmektir.
     *
     * @throws SubscriptionChangeRejected
     */
    public function previewPlanChange(Subscription $subscription, Plan $plan): PlanChangePreview
    {
        $this->assertLive($subscription);

        $items = $subscription->items()->get();
        $now = CarbonImmutable::now();
        $current = PlanItems::effective($items, $now);
        $next = PlanItems::pending($items, $now)->first() ?? $current;

        if ($current === null || $next->plan_id === $plan->id) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.plan_unchanged');
        }

        if ($current->plan_id === $plan->id) {
            return new PlanChangePreview($current, $plan, $current->unit_amount, '0', upgrade: false, revert: true);
        }

        $price = PlanPrice::query()->where('plan_id', $plan->id)->where('currency', $subscription->currency->value)->where('billing_period', $subscription->billing_period->value)->first();

        if ($price === null || ! $plan->is_active) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.plan_not_sold');
        }

        $difference = $this->money->subtract($price->amount, $current->unit_amount);

        return new PlanChangePreview($current, $plan, $price->amount, $difference, upgrade: $this->money->isPositive($difference), revert: false);
    }

    /**
     * Plan değişikliği. Yükseltme (yeni fiyat daha yüksek) anında ve orantılı farkla siparişe bağlanır ve sipariş döner;
     * düşürme dönem sonuna planlanır, yürürlükteki plana dönüş planlanan değişikliği geri alır (sipariş gerekmez, null döner).
     *
     * Aboneliğin aynı anda en çok BİR ödenebilir yükseltme siparişi olur: son seçim geçerlidir, öncekiler (sağlayıcıdaki
     * oturumlarıyla birlikte) kapatılır. Eşzamanlı istekler abonelik kilidiyle sıraya girer.
     *
     * @throws SubscriptionChangeRejected
     */
    public function changePlan(Subscription $subscription, Plan $plan): ?Order
    {
        try {
            return Cache::lock('billing:plan-change:'.$subscription->public_id, self::CHANGE_LOCK_SECONDS)
                ->block(self::CHANGE_LOCK_WAIT_SECONDS, fn (): ?Order => $this->changePlanLocked($subscription, $plan));
        } catch (LockTimeoutException) {
            throw SubscriptionChangeRejected::translated('billing_checkout.errors.busy');
        }
    }

    /**
     * Plan değişikliği siparişinin farkı artık geçersiz mi: sipariş açıldıktan SONRA yürürlüğe başka bir plan kalemi
     * girdiyse (başka bir yükseltme karşılandı ya da planlanan değişiklik başladı) fark yanlış plana göre hesaplanmıştır.
     */
    public function isStalePlanChange(Order $order): bool
    {
        $subscription = $order->subscription_id === null ? null : Subscription::query()->find($order->subscription_id);
        $item = $subscription === null ? null : PlanItems::effective($subscription->items()->get(), CarbonImmutable::now());

        if ($item === null || $order->placed_at === null) {
            return false;
        }

        if ($item->added_at->gt($order->placed_at)) {
            return true;
        }

        // Aynı saniyede: kalem başka bir plan değişikliği siparişinden geldiyse yine eskimiştir.
        return $item->added_at->equalTo($order->placed_at) && $item->order_item_id !== null && OrderItem::query()
            ->whereKey($item->order_item_id)->where('order_id', '!=', $order->id)
            ->whereIn('order_id', Order::query()->select('id')->where('type', OrderType::PlanChange->value))
            ->exists();
    }

    /** @throws SubscriptionChangeRejected */
    private function changePlanLocked(Subscription $subscription, Plan $plan): ?Order
    {
        // Geçersiz istek açık siparişlere dokunmadan reddedilir.
        $this->previewPlanChange($subscription->refresh(), $plan);
        $this->retireOpenUpgrades($subscription);

        return DB::transaction(function () use ($subscription, $plan): ?Order {
            Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $change = $this->previewPlanChange($subscription->refresh(), $plan);

            if ($change->upgrade) {
                return $this->orders->place(new PlaceOrderRequest(
                    $subscription->customer, $subscription->currency->value, $subscription->billing_period, [QuoteItem::plan($plan->id, $change->difference)],
                    OrderType::PlanChange, OrderSource::Checkout, null, $subscription, $this->window($subscription),
                ));
            }

            $this->supersedePendingPlans($subscription);

            if ($change->revert) {
                $change->current->forceFill(['status' => ItemStatus::Active, 'removal_at' => null])->save();
            } else {
                $change->current->forceFill(['status' => ItemStatus::ScheduledRemoval, 'removal_at' => $subscription->current_period_end])->save();

                (new SubscriptionItem)->forceFill([
                    'subscription_id' => $subscription->id,
                    'kind' => ItemKind::Plan,
                    'plan_id' => $change->plan->id,
                    'quantity' => 1,
                    'unit_amount' => $change->price,
                    'status' => ItemStatus::Active,
                    'added_at' => $subscription->current_period_end,
                ])->save();
            }

            $this->refreshOpenRenewal($subscription);

            return null;
        });
    }

    /**
     * Bekleyen yükseltme siparişlerini kapatır. Ödenmiş ama henüz karşılanmamış yükseltme varken yeni seçim kabul edilmez
     * (para alınmıştır; sonuç beklenir). İncelemeye düşmüş ödemeler yeni seçimi engellemez.
     *
     * @throws SubscriptionChangeRejected
     */
    private function retireOpenUpgrades(Subscription $subscription): void
    {
        $upgrades = fn (): Builder => Order::query()->where('subscription_id', $subscription->id)->where('type', OrderType::PlanChange->value);

        if ($upgrades()->where('status', OrderStatus::Paid->value)->whereDoesntHave('payments', fn (Builder $payments) => $payments->where('needs_review', true))->exists()) {
            throw SubscriptionChangeRejected::translated('site_customer_area.errors.upgrade_paid');
        }

        // Döngü bağımlılığı (ödeme eşitleme -> karşılama -> abonelik) nedeniyle oturum açıcı gerektiğinde çözülür.
        $sessions = app(PaymentSessionOpener::class);

        foreach ($upgrades()->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value])->get() as $order) {
            try {
                $sessions->retire($order, fn (Order $open) => $this->voidAndCancel($open, 'plan_change_superseded'));
            } catch (CheckoutRejected $rejected) {
                throw SubscriptionChangeRejected::translated($rejected->messageKey);
            }
        }
    }

    /**
     * İptal. Dönem sonunda: yenileme yapılmaz, hizmet ödenmiş dönem sonuna dek sürer. Hemen: abonelik kapanır,
     * yetki ödenmiş dönem + tolerans sonunda düşer (yetkiyi anında kesmek iade akışındadır).
     */
    public function cancel(Subscription $subscription, CancelReason $reason, bool $atPeriodEnd = true, ?string $note = null): Subscription
    {
        if (! $subscription->status->isLive()) {
            return $subscription;
        }

        return DB::transaction(function () use ($subscription, $reason, $atPeriodEnd, $note): Subscription {
            $now = CarbonImmutable::now();

            $subscription->forceFill([
                'cancel_reason' => $reason,
                'cancel_note' => $note,
                'cancelled_at' => $now,
                'next_invoice_at' => null,
            ] + ($atPeriodEnd
                ? ['cancel_at_period_end' => true]
                : ['status' => SubscriptionStatus::Cancelled, 'ended_at' => $now]))->save();

            $this->closeOpenRenewal($subscription);
            $this->notifier->cancelled($subscription, $this->planName($subscription));

            return $subscription;
        });
    }

    /** Dönem sonu iptalinden vazgeçer (yenileme zamanı yeniden kurulur). */
    public function resume(Subscription $subscription): Subscription
    {
        if (! $subscription->cancel_at_period_end || ! $subscription->status->isLive()) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.not_resumable');
        }

        $subscription->forceFill([
            'cancel_at_period_end' => false,
            'cancel_reason' => null,
            'cancel_note' => null,
            'cancelled_at' => null,
            'next_invoice_at' => $this->clock->nextInvoiceAt($subscription->current_period_end, $subscription->billing_period),
        ])->save();

        return $subscription;
    }

    /**
     * İkram dönem uzatması: dönem sonunu ileri alır, bir sonraki fatura tarihini yeniden hesaplar ve yetkileri yeniden
     * yazar. Yenileme/tahsilat işleri gibi satırı kilitleyerek okur; aynı anda çalışan bir yenileme dönemi ezemez.
     */
    public function extendPeriod(Subscription $subscription, int $days): Subscription
    {
        return DB::transaction(function () use ($subscription, $days): Subscription {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $end = $locked->current_period_end->addDays($days);

            $locked->forceFill([
                'current_period_end' => $end,
                'next_invoice_at' => $locked->cancel_at_period_end ? null : $this->clock->nextInvoiceAt($end, $locked->billing_period),
            ])->save();

            $this->entitlements->syncSubscription($locked->refresh());

            return $locked;
        });
    }

    /** Dönem sonu gelen ve iptali istenmiş aboneliği sonlandırır: yenileme yok, kalemler kapanır. */
    public function expire(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription): Subscription {
            $end = $subscription->current_period_end;

            $subscription->items()->where('status', '!=', ItemStatus::Removed->value)->get()->each(
                fn (SubscriptionItem $item) => $item->forceFill(['status' => ItemStatus::Removed, 'removed_at' => $end, 'removal_reason' => 'subscription_ended'])->save(),
            );

            $subscription->forceFill(['status' => SubscriptionStatus::Expired, 'ended_at' => $end, 'next_invoice_at' => null])->save();

            return $subscription;
        });
    }

    /** Bildirimlerde gösterilen plan adı: verilen anda (varsayılan: şimdi) yürürlükteki plan. */
    public function planName(Subscription $subscription, ?CarbonImmutable $at = null): string
    {
        $item = PlanItems::effective($subscription->items()->with('plan')->get(), $at ?? CarbonImmutable::now());

        return (string) $item?->plan?->name;
    }

    /** Ödenmemiş yenileme siparişi ve faturası varsa kapatır; kapatılan sipariş sayısını döndürür. */
    private function closeOpenRenewal(Subscription $subscription, string $reason = 'subscription_cancelled'): int
    {
        return Order::query()
            ->where('subscription_id', $subscription->id)->where('type', OrderType::Renewal->value)
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value])
            ->get()
            ->each(fn (Order $order) => $this->voidAndCancel($order, $reason))
            ->count();
    }

    /** Ödenmemiş siparişi, kesilmiş faturasını geçersiz kılarak iptal eder. */
    private function voidAndCancel(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                return;
            }

            foreach ($locked->invoices()->where('status', InvoiceStatus::Issued->value)->get() as $invoice) {
                try {
                    $this->invoices->void($invoice, $reason);
                } catch (InvoiceException) {
                    // Kısmen ödenmiş/bağlanmış fatura geçersiz kılınamaz; kredi notu akışına bırakılır.
                }
            }

            $this->orders->cancel($locked, $reason);
        });
    }

    /**
     * Kalemler değişince önceden hazırlanmış (henüz ödenmemiş) sonraki dönem yenilemesi eski tutarı taşır: kapatılır ve
     * yeniden hazırlanacak şekilde fatura zamanı kurulur. Dönemi geçmiş borç siparişine dokunulmaz.
     */
    private function refreshOpenRenewal(Subscription $subscription): void
    {
        if ($subscription->current_period_end->isPast() || $this->closeOpenRenewal($subscription, 'plan_changed') === 0) {
            return;
        }

        $subscription->forceFill(['next_invoice_at' => $this->clock->nextInvoiceAt($subscription->current_period_end, $subscription->billing_period)])->save();
    }

    /** Henüz başlamamış plan kalemlerini yerine yenisi geçtiği için kapatır. */
    private function supersedePendingPlans(Subscription $subscription): void
    {
        $now = CarbonImmutable::now();

        PlanItems::pending($subscription->items()->get(), $now)->each(
            fn (SubscriptionItem $item) => $item->forceFill(['status' => ItemStatus::Removed, 'removed_at' => $now, 'removal_reason' => 'plan_superseded'])->save(),
        );
    }

    /** Plan değişikliğinde yürürlükteki plan kalemini kapatır; yeni kalemin tam birim fiyatını (eski + fark) döndürür. */
    private function replacePlanItem(Subscription $subscription, string $difference): string
    {
        $now = CarbonImmutable::now();
        $old = PlanItems::effective($subscription->items()->get(), $now) ?? throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.current_plan_missing');

        $this->supersedePendingPlans($subscription);
        $old->forceFill(['status' => ItemStatus::Removed, 'removed_at' => $now, 'removal_reason' => 'plan_changed'])->save();
        $this->refreshOpenRenewal($subscription);

        return $this->money->add($old->unit_amount, $difference);
    }

    private function linkOrderItem(OrderItem $orderItem, SubscriptionItem $item): void
    {
        $orderItem->forceFill(['subscription_item_id' => $item->id, 'fulfilled_at' => now()])->save();
    }

    private function cyclesAfterFirst(Order $order): ?int
    {
        if ($order->coupon === null) {
            return null;
        }

        $initial = $this->coupons->initialCycles($order->coupon);

        return $initial === null ? null : max($initial - 1, 0);
    }

    private function window(Subscription $subscription): ProrationWindow
    {
        return new ProrationWindow($subscription->current_period_start, $subscription->current_period_end, CarbonImmutable::now());
    }

    /** @throws SubscriptionChangeRejected */
    private function assertLive(Subscription $subscription): void
    {
        if (! $subscription->status->isLive() || $subscription->cancel_at_period_end) {
            throw SubscriptionChangeRejected::translated('billing_panel.subscriptions.errors.not_eligible');
        }
    }
}
