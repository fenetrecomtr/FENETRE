<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\Subscriptions\PlanItems;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Support\Collection;

/**
 * Abonelik sekmesinin görünüm verisi: canlı abonelikler eylem durumlarıyla (plan değiştir, iptal, devam, ödeme yöntemi),
 * bitmiş abonelikler yalnız özet olarak. Eylemlerin kendisi `PortalSubscriptionService`'tedir; burada yalnız hangi eylemin
 * sunulabileceği ve gösterilecek tutarlar hazırlanır. Tutarlar `brick/math` ile toplanır, float kullanılmaz.
 */
final class PortalSubscriptionCards
{
    public function __construct(
        private readonly PortalOverview $overview,
        private readonly PortalSubscriptionService $actions,
    ) {}

    /**
     * Canlı abonelikler (iptal edilmek üzere olanlar dahil).
     *
     * @return list<array<string, mixed>>
     */
    public function live(Customer $customer): array
    {
        $live = $this->overview->subscriptions($customer)->filter(fn (Subscription $subscription): bool => $subscription->status->isLive());

        if ($live->isEmpty()) {
            return [];
        }

        // Satın alınabilir plan kataloğu tüm kartlar için BİR kez okunur (kart başına yeniden sorgu çıkmaz).
        $catalog = $this->actions->purchasablePlans();

        return array_values($live->map(fn (Subscription $subscription): array => $this->card($subscription, $catalog))->all());
    }

    /**
     * Bitmiş (iptal edilmiş ya da süresi dolmuş) abonelikler: yalnız özet.
     *
     * @return list<array{id: string, plan: string, status: array{label: string, variant: string}, ended: string|null}>
     */
    public function ended(Customer $customer): array
    {
        return array_values($this->overview->subscriptions($customer)
            ->reject(fn (Subscription $subscription): bool => $subscription->status->isLive())
            ->map(fn (Subscription $subscription): array => [
                'id' => $subscription->public_id,
                'plan' => $this->planName($subscription),
                'status' => $this->status($subscription),
                'ended' => PortalFormat::date($subscription->ended_at ?? $subscription->cancelled_at ?? $subscription->current_period_end),
            ])
            ->all());
    }

    /**
     * Ana sayfa özeti için en öncelikli canlı abonelik (yoksa null).
     *
     * @return array<string, mixed>|null
     */
    public function primary(Customer $customer): ?array
    {
        return $this->live($customer)[0] ?? null;
    }

    /**
     * @param  Collection<int, Plan>  $catalog
     * @return array<string, mixed>
     */
    private function card(Subscription $subscription, Collection $catalog): array
    {
        $cancelling = $subscription->cancel_at_period_end;
        $next = $subscription->next_invoice_at ?? $subscription->current_period_end;
        $amount = $this->currentNet($subscription);

        return [
            'id' => $subscription->public_id,
            'plan' => $this->planName($subscription),
            'modules' => $this->moduleNames($subscription),
            'status' => $this->status($subscription),
            'attention' => in_array($subscription->status, [SubscriptionStatus::PastDue, SubscriptionStatus::Unpaid], true),
            'period' => $subscription->billing_period->getLabel(),
            'amount' => PortalFormat::money($amount, $subscription->currency->value),
            'upcoming' => $cancelling ? null : $this->upcoming($subscription, $amount),
            'periodStart' => PortalFormat::date($subscription->current_period_start),
            'periodStartIso' => PortalFormat::iso($subscription->current_period_start),
            'periodEnd' => PortalFormat::date($subscription->current_period_end),
            'periodEndIso' => PortalFormat::iso($subscription->current_period_end),
            'next' => $cancelling ? null : PortalFormat::date($next),
            'nextIso' => $cancelling ? null : PortalFormat::iso($next),
            'trialEnds' => $subscription->status === SubscriptionStatus::Trialing ? PortalFormat::date($subscription->trial_ends_at) : null,
            'cancelling' => $cancelling,
            'method' => $this->method($subscription->defaultPaymentMethod),
            'plans' => $cancelling ? [] : $this->planOptions($subscription, $catalog),
        ];
    }

    private function planName(Subscription $subscription): string
    {
        $item = PlanItems::effective($subscription->items, now())
            ?? $subscription->items->first(fn (SubscriptionItem $item): bool => $item->kind === ItemKind::Plan);

        return (string) $item?->plan?->name;
    }

    /** @return list<string> */
    private function moduleNames(Subscription $subscription): array
    {
        return array_values($subscription->items
            ->filter(fn (SubscriptionItem $item): bool => $item->kind === ItemKind::Module && $item->status !== ItemStatus::Removed)
            ->map(fn (SubscriptionItem $item): string => (string) $item->module?->name)
            ->filter()
            ->all());
    }

    /** Bugün yürürlükte olan kalemlerin dönem başına net tutarı (planlanan plan henüz sayılmaz). */
    private function currentNet(Subscription $subscription): string
    {
        $plan = PlanItems::effective($subscription->items, now());
        $modules = $subscription->items->filter(fn (SubscriptionItem $item): bool => $item->kind === ItemKind::Module && PlanItems::inEffect($item, now()));

        return $this->sum($modules->when($plan !== null, fn (Collection $items): Collection => $items->push($plan)), fn (SubscriptionItem $item): string => $item->unit_amount);
    }

    /**
     * Sonraki dönemde faturalanacak plan ve tutar; bugünkünden farklı değilse null.
     *
     * @return array{date: string|null, plan: string, amount: string}|null
     */
    private function upcoming(Subscription $subscription, string $currentAmount): ?array
    {
        $end = $subscription->current_period_end;
        $billed = $subscription->items->filter(fn (SubscriptionItem $item): bool => $item->status === ItemStatus::Active && $item->added_at->lte($end));
        $current = PlanItems::effective($subscription->items, now());
        $plan = PlanItems::pending($subscription->items, now())->first() ?? $current;
        $amount = $this->sum($billed, fn (SubscriptionItem $item): string => $item->pending_unit_amount !== null && $item->pending_effective_at !== null && $item->pending_effective_at->lte($end)
            ? $item->pending_unit_amount
            : $item->unit_amount);

        if ($plan?->plan_id === $current?->plan_id && BigDecimal::of($amount)->isEqualTo($currentAmount)) {
            return null;
        }

        return [
            'date' => PortalFormat::date($end),
            'plan' => (string) $plan?->plan?->name,
            'amount' => PortalFormat::money($amount, $subscription->currency->value),
        ];
    }

    /**
     * Birim tutar x adet toplamı (`brick/math`).
     *
     * @param  Collection<int, SubscriptionItem>  $items
     * @param  Closure(SubscriptionItem): string  $unit
     */
    private function sum(Collection $items, Closure $unit): string
    {
        return (string) $items->reduce(
            fn (BigDecimal $total, SubscriptionItem $item): BigDecimal => $total->plus(BigDecimal::of($unit($item))->multipliedBy((int) $item->quantity)),
            BigDecimal::zero(),
        );
    }

    /**
     * @return array{label: string, variant: string}
     */
    private function status(Subscription $subscription): array
    {
        $variant = match ($subscription->status) {
            SubscriptionStatus::Active => 'success',
            SubscriptionStatus::Trialing => 'info',
            SubscriptionStatus::PastDue, SubscriptionStatus::Unpaid => 'warning',
            SubscriptionStatus::Cancelled, SubscriptionStatus::Expired => 'secondary',
        };

        return ['label' => $subscription->status->getLabel(), 'variant' => $variant];
    }

    /**
     * Varsayılan ödeme yöntemi: kart markası, son dört hane ve son kullanma ayı/yılı. Kart numarasının başka hiçbir parçası portala gelmez.
     *
     * @return array{brand: string, last4: string, expires: string|null}|null
     */
    private function method(?PaymentMethod $method): ?array
    {
        if ($method === null) {
            return null;
        }

        return [
            'brand' => (string) ($method->brand ?: __('site_customer_area.subscription.card')),
            'last4' => (string) $method->last4,
            'expires' => $method->exp_month !== null && $method->exp_year !== null
                ? sprintf('%02d/%d', $method->exp_month, $method->exp_year)
                : null,
        ];
    }

    /**
     * Geçilebilecek planlar ve aboneliğin para biriminde/döneminde net fiyatı: `[kod, etiket]`.
     *
     * @param  Collection<int, Plan>  $catalog  Satın alınabilir plan kataloğu (istek başına bir kez okunmuş)
     * @return list<array{code: string, label: string}>
     */
    private function planOptions(Subscription $subscription, Collection $catalog): array
    {
        return array_values($this->actions->eligiblePlans($subscription, $catalog)
            ->map(fn (Plan $plan): array => [
                'code' => $plan->code,
                'label' => $this->planLabel($plan, $subscription),
            ])
            ->all());
    }

    private function planLabel(Plan $plan, Subscription $subscription): string
    {
        $price = $plan->prices->first(fn (PlanPrice $price): bool => $price->currency === $subscription->currency && $price->billing_period === $subscription->billing_period);

        return $price === null
            ? (string) $plan->name
            : __('site_customer_area.subscription.plan_option', [
                'plan' => (string) $plan->name,
                'price' => PortalFormat::money($price->amount, $price->currency->value),
                'period' => $price->billing_period->getLabel(),
            ]);
    }
}
