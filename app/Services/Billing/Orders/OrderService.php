<?php

namespace App\Services\Billing\Orders;

use App\Contracts\Billing\MoneyCalculator;
use App\Contracts\Billing\SellerIdentityProvider;
use App\Enums\Billing\BillingSequenceScope;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\RefundStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Refund;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Coupons\CouponService;
use App\Services\Billing\Numbering\BillingNumberGenerator;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\Quote;
use App\Services\Billing\Pricing\QuoteRequest;
use App\Services\Billing\Profiles\BillingProfileResolver;
use App\Services\Billing\Tax\TaxBlocked;
use App\Services\Billing\Tax\TaxContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Sipariş yaşam döngüsü: sepet -> yerleştirme (fiyat/vergi/kupon dondurma, numara) -> ödeme -> karşılama; iptal,
 * süre aşımı ve iade durumu. Durum geçişleri yalnız `OrderStateMachine` üzerinden yapılır.
 *
 * Bir sipariş TEK para birimi taşır (TRY/EUR/USD); fatura bilgisi, vergi kararı, tutarlar ve kupon yerleştirme anında
 * siparişe KOPYALANIR (anlık görüntü) ve sonrasında değişmez.
 */
final class OrderService
{
    public function __construct(
        private readonly PriceQuoter $quoter,
        private readonly OrderStateMachine $states,
        private readonly CouponService $coupons,
        private readonly BillingNumberGenerator $numbers,
        private readonly BillingProfileResolver $profiles,
        private readonly SellerIdentityProvider $seller,
        private readonly MoneyCalculator $money,
    ) {}

    /**
     * Siparişi hesaplayıp yerleştirir (`pending`). Tüm yazımlar tek işlemdedir; hata olursa numara ve kupon hakkı geri alınır.
     *
     * @throws TaxBlocked Vergi kararı satışı engelliyorsa
     * @throws CouponRejected Kupon uygulanamıyorsa
     * @throws PriceUnavailable Fiyat satırı eksikse
     * @throws InvalidArgumentException Para birimi mevcut abonelikten farklıysa
     */
    public function place(PlaceOrderRequest $request): Order
    {
        if ($request->subscription !== null && $request->subscription->currency->value !== $request->currency) {
            throw new InvalidArgumentException('Sipariş para birimi aboneliğin para biriminden farklı olamaz.');
        }

        $profile = $this->profiles->forCustomer($request->customer);
        $locale = $request->locale ?? $profile->locale;
        $at = CarbonImmutable::now();

        $quote = $this->quoter->quote(new QuoteRequest(
            $request->currency,
            $request->billingPeriod,
            $request->items,
            TaxContext::fromProfile($profile, $this->seller->countryCode(), $at),
            $locale,
            $request->couponCode,
            $request->customer,
            $request->proration,
            $request->type === OrderType::Renewal,
        ));

        if ($quote->tax->isBlocked()) {
            throw new TaxBlocked($quote->tax->blockReason);
        }

        return DB::transaction(function () use ($request, $profile, $quote, $locale, $at): Order {
            $order = $this->persistCart($request, $profile, $quote, $locale, $at);

            if ($quote->coupon !== null) {
                $this->coupons->reserve($quote->coupon, $order, $request->customer, $quote->discountTotal);
            }

            $order->forceFill([
                'number' => $this->numbers->next(BillingSequenceScope::Order, $at),
                'placed_at' => $at,
                'expires_at' => $at->addMinutes((int) config('billing.order_ttl_minutes')),
            ]);
            $this->states->transition($order, OrderStatus::Pending);

            return $order->load('items');
        });
    }

    /** Ödemesi doğrulanmış siparişi `paid` yapar. */
    public function markPaid(Order $order, ?CarbonInterface $paidAt = null): Order
    {
        return $this->states->transition($order, OrderStatus::Paid, $paidAt);
    }

    /** Yetkiler yazılıp fatura kesildikten sonra siparişi `fulfilled` yapar. */
    public function markFulfilled(Order $order, ?CarbonInterface $at = null): Order
    {
        return $this->states->transition($order, OrderStatus::Fulfilled, $at);
    }

    /** Ödeme reddedildiğinde siparişi `failed` yapar (süre dolana dek aynı siparişle yeniden denenebilir). */
    public function markFailed(Order $order): Order
    {
        return $this->states->transition($order, OrderStatus::Failed);
    }

    /** İptal eder ve kupon kullanım hakkını geri verir. */
    public function cancel(Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $this->states->transition($order, OrderStatus::Cancelled, null, $reason);
            $this->coupons->releaseForOrder($order);

            return $order;
        });
    }

    /** Süresi dolan siparişi kapatır ve kupon hakkını geri verir. */
    public function expire(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $this->states->transition($order, OrderStatus::Expired);
            $this->coupons->releaseForOrder($order);

            return $order;
        });
    }

    /** Süresi dolmuş `pending`/`failed` siparişleri kapatır; kapatılan sipariş sayısını döndürür. */
    public function expireDue(?CarbonInterface $now = null): int
    {
        $expired = 0;

        Order::query()
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value])
            ->where('expires_at', '<=', $now ?? now())
            ->each(function (Order $order) use (&$expired): void {
                try {
                    $this->expire($order);
                    $expired++;
                } catch (InvalidTransition) {
                    // Sipariş taramayla yarışta ödendi/iptal edildi: kapatılmaz, atlanır.
                }
            });

        return $expired;
    }

    /**
     * Başarılı iadelerin toplamına göre sipariş durumunu `partially_refunded`/`refunded` yapar. Hiç başarılı iade yoksa
     * veya durum zaten güncelse hiçbir şey değişmez.
     */
    public function syncRefundStatus(Order $order): Order
    {
        $refunded = $this->money->sum(array_values(
            $order->refunds()->where('status', RefundStatus::Succeeded->value)->get()->map(fn (Refund $refund): string => $refund->amount)->all(),
        ));

        if ($this->money->isZero($refunded)) {
            return $order;
        }

        $target = $this->money->compare($refunded, $order->total) >= 0 ? OrderStatus::Refunded : OrderStatus::PartiallyRefunded;

        return $order->status === $target || ! $this->states->can($order->status, $target)
            ? $order
            : $this->states->transition($order, $target);
    }

    /** Sepet satırını (yoksa yenisini) fiyat/vergi/fatura bilgisi anlık görüntüsü ve kalemlerle doldurur. */
    private function persistCart(PlaceOrderRequest $request, BillingProfile $profile, Quote $quote, string $locale, CarbonImmutable $at): Order
    {
        $order = $request->cart ?? new Order;

        if ($order->exists) {
            $order->items()->delete();
        }

        $order->forceFill([
            'customer_id' => $request->customer->id,
            'subscription_id' => $request->subscription?->id,
            'type' => $request->type,
            'status' => OrderStatus::Cart,
            'source' => $request->source,
            'currency' => $quote->currency,
            'subtotal' => $quote->subtotal,
            'discount_total' => $quote->discountTotal,
            'tax_total' => $quote->taxTotal,
            'total' => $quote->total,
            'coupon_id' => $quote->coupon?->id,
            'tax_treatment' => $quote->tax->treatment,
            'tax_rate' => $quote->tax->rate,
            'tax_note_key' => $quote->tax->noteKey,
            'bill_name' => $profile->billing_name,
            'bill_tax_office' => $profile->tax_office,
            'bill_tax_id_type' => $profile->tax_id_type,
            'bill_tax_id' => $profile->tax_id,
            'bill_country' => $profile->country_code,
            'bill_city' => $profile->city,
            'bill_postal_code' => $profile->postal_code,
            'bill_address' => $profile->address,
            'bill_email' => $profile->invoice_email,
            'locale' => $locale,
            'period_start' => $request->proration === null ? $at : $request->proration->now,
            'period_end' => $this->periodEnd($request, $at),
            'ip' => $request->ip,
            'user_agent' => $request->userAgent === null ? null : mb_substr($request->userAgent, 0, 255),
            'notes' => $request->notes,
        ])->save();

        foreach ($quote->lines as $index => $line) {
            (new OrderItem)->forceFill([
                'order_id' => $order->id,
                'kind' => $line->kind,
                'plan_id' => $line->kind === ItemKind::Plan ? $line->targetId : null,
                'module_id' => $line->kind === ItemKind::Module ? $line->targetId : null,
                'description' => $line->description,
                'billing_period' => $line->billingPeriod,
                'quantity' => 1,
                'unit_amount' => $line->unitAmount,
                'discount_amount' => $line->discountAmount,
                'net_amount' => $line->netAmount,
                'tax_rate' => $line->taxRate,
                'tax_amount' => $line->taxAmount,
                'total' => $line->total,
                'period_start' => $order->period_start,
                'period_end' => $order->period_end,
                'proration_days' => $line->prorationDays,
                'proration_total_days' => $line->prorationTotalDays,
                'sort_order' => $index,
            ])->save();
        }

        return $order;
    }

    /** Hizmet dönemi bitişi: orantılı siparişte mevcut dönemin sonu, tek seferlikte yok, aksi halde bir dönem sonrası. */
    private function periodEnd(PlaceOrderRequest $request, CarbonImmutable $at): ?CarbonImmutable
    {
        if ($request->proration !== null) {
            return $request->proration->periodEnd;
        }

        return match ($request->billingPeriod) {
            BillingPeriod::Monthly => $at->addMonthsNoOverflow(1),
            BillingPeriod::Yearly => $at->addYearsNoOverflow(1),
            BillingPeriod::OneTime => null,
        };
    }
}
