<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\RenewalMetrics;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Services\Dashboard\MoneyAggregator;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\RenewalRow;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Yaklaşan abonelik yenilemeleri. Yenileme tutarı, aboneliğin etkin kalemlerinin (birim fiyat x adet) toplamıdır ve
 * aboneliğin kendi para biriminde kalır. Dönem sonunda iptal edilecek abonelikler yenilenmeyeceği için listelenmez.
 */
final class EloquentRenewalMetrics implements RenewalMetrics
{
    use RemembersMetric;

    /** @var list<string> */
    private const LIVE = [SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value];

    public function __construct(private readonly MoneyAggregator $money) {}

    public function upcoming(int $days, int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::Renewals, "upcoming:{$days}:{$limit}", null, $this->ttl(), function () use ($days, $limit): MetricResult {
            $rows = $this->renewing($days)
                ->orderBy('current_period_end')
                ->limit($limit)
                ->get()
                ->map(fn (Subscription $subscription): RenewalRow => new RenewalRow(
                    $subscription->public_id,
                    $subscription->customer->name,
                    new Money($this->amountOf($subscription), $subscription->currency->value),
                    CarbonImmutable::instance($subscription->current_period_end),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    /** Yenilenmesi tehlikede olan tutar: ödemesi gecikmiş ya da otomatik tahsilat için ödeme yöntemi olmayan abonelikler. */
    public function atRiskAmount(int $days): MetricResult
    {
        return $this->remember(DashboardDomain::Renewals, "at_risk:{$days}", null, $this->ttl(), function () use ($days): MetricResult {
            $totals = [];

            $this->renewing($days)
                ->where(function (Builder $query): void {
                    $query->where('status', SubscriptionStatus::PastDue->value)
                        ->orWhere(fn (Builder $inner) => $inner->where('collection_method', CollectionMethod::ChargeAutomatically->value)->whereNull('default_payment_method_id'));
                })
                ->get()
                ->each(function (Subscription $subscription) use (&$totals): void {
                    $totals = $this->money->add($totals, $subscription->currency->value, $this->amountOf($subscription));
                });

            return MetricResult::value($this->money->toMoney($totals, null));
        });
    }

    /**
     * Önümüzdeki `$days` gün içinde dönemi biten, iptali planlanmamış canlı abonelikler (etkin kalemleriyle).
     *
     * @return Builder<Subscription>
     */
    private function renewing(int $days): Builder
    {
        return Subscription::query()
            ->whereIn('status', self::LIVE)
            ->where('cancel_at_period_end', false)
            ->where('current_period_end', '>=', now())
            ->where('current_period_end', '<=', now()->addDays($days))
            ->select(['id', 'public_id', 'customer_id', 'currency', 'status', 'collection_method', 'default_payment_method_id', 'current_period_end'])
            ->with([
                'customer' => fn ($query) => $query->withTrashed()->select(['id', 'name']),
                'items' => fn ($query) => $query->where('status', ItemStatus::Active->value)->select(['id', 'subscription_id', 'unit_amount', 'quantity']),
            ]);
    }

    private function amountOf(Subscription $subscription): string
    {
        return (string) $subscription->items->reduce(
            fn (BigDecimal $sum, SubscriptionItem $item): BigDecimal => $sum->plus(BigDecimal::of((string) $item->unit_amount)->multipliedBy($item->quantity)),
            BigDecimal::zero(),
        )->toScale(MoneyAggregator::SCALE);
    }

    private function ttl(): int
    {
        return (int) config('panel.dashboard.cache_ttl.chart', 300);
    }
}
