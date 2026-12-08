<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\CustomerMetrics;
use App\Models\Customer;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricTrend;
use App\Support\Dashboard\Rows\CustomerRow;
use Carbon\CarbonImmutable;

/** Müşteri ölçümleri: sayı, dönemdeki yeni müşteri (önceki dönemle eğilim) ve son eklenenler. */
final class EloquentCustomerMetrics implements CustomerMetrics
{
    use RemembersMetric;

    public function total(): MetricResult
    {
        return $this->remember(DashboardDomain::Customers, 'total', null, $this->ttl('counts'), fn (): MetricResult => MetricResult::value(Customer::query()->count()));
    }

    public function newInRange(DashboardFilter $filter): MetricResult
    {
        return $this->remember(DashboardDomain::Customers, 'new', $filter, $this->ttl('counts'), function () use ($filter): MetricResult {
            $current = $this->createdBetween($filter);
            $previous = $this->createdBetween($filter->previousPeriod());

            return MetricResult::value($current, MetricTrend::between((string) $current, (string) $previous));
        });
    }

    public function recent(int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::Customers, 'recent:'.$limit, null, $this->ttl('lists'), function () use ($limit): MetricResult {
            $rows = Customer::query()
                ->select(['public_id', 'name', 'type', 'created_at'])
                ->latest('created_at')->latest('id')
                ->limit($limit)
                ->get()
                ->map(fn (Customer $customer): CustomerRow => new CustomerRow(
                    $customer->public_id,
                    $customer->name,
                    $customer->type->value,
                    CarbonImmutable::instance($customer->created_at),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    private function createdBetween(DashboardFilter $filter): int
    {
        return Customer::query()->where('created_at', '>=', $filter->from)->where('created_at', '<', $filter->to)->count();
    }

    private function ttl(string $kind): int
    {
        return (int) config("panel.dashboard.cache_ttl.{$kind}", 60);
    }
}
