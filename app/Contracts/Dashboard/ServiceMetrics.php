<?php

namespace App\Contracts\Dashboard;

use App\Support\Dashboard\MetricResult;

/**
 * Hizmet sayfası sayıları: toplam, en az bir dilde yayımda olanlar ve henüz yayımlanmamış taslaklar.
 * Uygulaması `App\Support\Dashboard\Sources\EloquentServiceMetrics`; bağ `MetricsServiceProvider` içinde kurulur.
 */
interface ServiceMetrics
{
    /** @return MetricResult<int> */
    public function total(): MetricResult;

    /** @return MetricResult<int> */
    public function published(): MetricResult;

    /** @return MetricResult<int> */
    public function drafts(): MetricResult;
}
