<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\RevenueMetrics;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Currency;
use App\Enums\Licensing\LicenseStatus;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\License;
use App\Services\Dashboard\MoneyAggregator;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricTrend;
use App\Support\Dashboard\Rows\PaymentFailureRow;
use App\Support\Dashboard\Rows\SeriesPoint;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Gelir ölçümleri. Para birimleri HİÇBİR zaman toplanmaz: her sonuç para birimi anahtarlı haritadır.
 *
 *  - Tahsilat (nakit): dönemde başarılı ödemeler eksi dönemde işlenen başarılı iadeler.
 *  - MRR (yinelenen gelir): canlı (etkin/gecikmiş) aboneliklerin etkin kalemleri; aylık x1, yıllık /12, tek seferlik hariç.
 *  Bu ikisi karışmaz; ayrı kartlarda gösterilir.
 */
final class EloquentRevenueMetrics implements RevenueMetrics
{
    use RemembersMetric;

    /** Zaman serisi aralıkları. */
    private const GRAINS = ['day', 'week', 'month'];

    public function __construct(private readonly MoneyAggregator $money) {}

    public function collected(DashboardFilter $filter): MetricResult
    {
        return $this->remember(DashboardDomain::Payments, 'collected', $filter, $this->ttl('counts'), function () use ($filter): MetricResult {
            $current = $this->collectedTotals($filter);
            $trend = null;

            // Eğilim yalnız tek para birimi seçiliyken anlamlıdır (birimler karşılaştırılamaz).
            if ($filter->currency !== null) {
                $previous = $this->collectedTotals($filter->previousPeriod());
                $key = $filter->currency->value;
                $trend = MetricTrend::between($current[$key] ?? '0', $previous[$key] ?? '0');
            }

            return MetricResult::value($this->money->toMoney($current, $filter->currency), $trend);
        });
    }

    public function mrr(DashboardFilter $filter): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, 'mrr', $filter, $this->ttl('chart'), function () use ($filter): MetricResult {
            $totals = [];

            $rows = Subscription::query()
                ->join('subscription_items', 'subscription_items.subscription_id', '=', 'subscriptions.id')
                ->whereIn('subscriptions.status', [SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value])
                ->where('subscription_items.status', ItemStatus::Active->value)
                ->when($filter->currency, fn (Builder $query, Currency $currency) => $query->where('subscriptions.currency', $currency->value))
                ->groupBy('subscriptions.currency', 'subscriptions.billing_period')
                ->selectRaw('subscriptions.currency as currency, subscriptions.billing_period as period, SUM(subscription_items.unit_amount * subscription_items.quantity) as total')
                ->toBase()
                ->get();

            foreach ($rows as $row) {
                $monthly = $this->money->monthly((string) $row->total, (string) $row->period);

                if ($monthly !== null) {
                    $totals = $this->money->add($totals, (string) $row->currency, $monthly);
                }
            }

            return MetricResult::value($this->money->toMoney($totals, $filter->currency));
        });
    }

    /**
     * Canlı aboneliği olmayan etkin lisans sayısı: MRR'a yansımayan ("fiyatsız") lisanslar.
     *
     * @return MetricResult<int>
     */
    public function unpricedLicenseCount(): MetricResult
    {
        return $this->remember(DashboardDomain::Licenses, 'unpriced', null, $this->ttl('chart'), fn (): MetricResult => MetricResult::value(
            License::query()
                ->where('status', LicenseStatus::Active->value)
                ->whereNotExists(fn ($query) => $query->select(DB::raw(1))->from('subscriptions')
                    ->whereColumn('subscriptions.license_id', 'licenses.id')
                    ->whereIn('subscriptions.status', [SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value]))
                ->count(),
        ));
    }

    public function series(DashboardFilter $filter, string $grain): MetricResult
    {
        $grain = in_array($grain, self::GRAINS, true) ? $grain : 'day';

        return $this->remember(DashboardDomain::Payments, 'series:'.$grain, $filter, $this->ttl('chart'), function () use ($filter, $grain): MetricResult {
            $daily = Payment::query()
                ->where('status', PaymentStatus::Succeeded->value)
                ->where('paid_at', '>=', $filter->from)->where('paid_at', '<', $filter->to)
                ->when($filter->currency, fn (Builder $query, Currency $currency) => $query->where('currency', $currency->value))
                ->selectRaw('DATE(paid_at) as day, currency, SUM(amount) as total')
                ->groupBy('day', 'currency')
                ->toBase()
                ->get();

            if ($daily->isEmpty()) {
                return MetricResult::empty();
            }

            $buckets = [];

            foreach ($daily as $row) {
                $label = $this->bucket(CarbonImmutable::parse((string) $row->day), $grain);
                $buckets[(string) $row->currency][$label] = (string) BigDecimal::of($buckets[(string) $row->currency][$label] ?? '0')->plus((string) $row->total);
            }

            $series = [];

            foreach ($buckets as $currency => $points) {
                ksort($points);
                $series[$currency] = array_map(
                    fn (string $label, string $amount): SeriesPoint => new SeriesPoint($label, $amount, $currency),
                    array_keys($points),
                    array_values($points),
                );
            }

            return MetricResult::value($series);
        });
    }

    public function failures(DashboardFilter $filter, int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::Payments, 'failures:'.$limit, $filter, $this->ttl('lists'), function () use ($filter, $limit): MetricResult {
            $rows = $this->failedQuery($filter)
                ->select(['id', 'public_id', 'customer_id', 'amount', 'currency', 'failure_code', 'created_at'])
                ->with(['customer' => fn ($query) => $query->withTrashed()->select(['id', 'name'])])
                ->latest('created_at')->latest('id')
                ->limit($limit)
                ->get()
                ->map(fn (Payment $payment): PaymentFailureRow => new PaymentFailureRow(
                    $payment->public_id,
                    $payment->customer->name,
                    new Money((string) $payment->amount, $payment->currency->value),
                    (string) $payment->failure_code,
                    CarbonImmutable::instance($payment->created_at),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    public function failureCount(DashboardFilter $filter): MetricResult
    {
        return $this->remember(DashboardDomain::Payments, 'failure_count', $filter, $this->ttl('lists'), fn (): MetricResult => MetricResult::value($this->failedQuery($filter)->count()));
    }

    /**
     * Para birimi başına (başarılı ödemeler - başarılı iadeler) toplamı.
     *
     * @return array<string, string>
     */
    private function collectedTotals(DashboardFilter $filter): array
    {
        $totals = [];

        $paid = Payment::query()
            ->where('status', PaymentStatus::Succeeded->value)
            ->where('paid_at', '>=', $filter->from)->where('paid_at', '<', $filter->to)
            ->when($filter->currency, fn (Builder $query, Currency $currency) => $query->where('currency', $currency->value))
            ->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->toBase()->get();

        foreach ($paid as $row) {
            $totals = $this->money->add($totals, (string) $row->currency, (string) $row->total);
        }

        $refunded = Refund::query()
            ->where('status', RefundStatus::Succeeded->value)
            ->where('processed_at', '>=', $filter->from)->where('processed_at', '<', $filter->to)
            ->when($filter->currency, fn (Builder $query, Currency $currency) => $query->where('currency', $currency->value))
            ->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->toBase()->get();

        foreach ($refunded as $row) {
            $totals = $this->money->add($totals, (string) $row->currency, (string) BigDecimal::of((string) $row->total)->negated());
        }

        return $totals;
    }

    /** @return Builder<Payment> */
    private function failedQuery(DashboardFilter $filter): Builder
    {
        return Payment::query()
            ->where('status', PaymentStatus::Failed->value)
            ->where('created_at', '>=', $filter->from)->where('created_at', '<', $filter->to)
            ->when($filter->currency, fn (Builder $query, Currency $currency) => $query->where('currency', $currency->value));
    }

    /** Günü, seçilen aralığın başlangıç tarihine (gün/hafta başı/ay başı) indirger. */
    private function bucket(CarbonImmutable $day, string $grain): string
    {
        return match ($grain) {
            'week' => $day->startOfWeek()->toDateString(),
            'month' => $day->startOfMonth()->toDateString(),
            default => $day->toDateString(),
        };
    }

    private function ttl(string $kind): int
    {
        return (int) config("panel.dashboard.cache_ttl.{$kind}", 60);
    }
}
