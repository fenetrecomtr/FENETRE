<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ActivationSummary;
use App\Support\Dashboard\Rows\ExpiringLicenseRow;

/**
 * Lisans ölçümleri.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentLicenseMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface LicenseMetrics
{
    /** @return MetricResult<int> */
    public function activeCount(): MetricResult;

    /** @return MetricResult<array<string, int>> */
    public function byStatus(): MetricResult;

    /** @return MetricResult<ActivationSummary> */
    public function activations(): MetricResult;

    /** @return MetricResult<list<ExpiringLicenseRow>> */
    public function expiringWithin(int $days, int $limit): MetricResult;
}
