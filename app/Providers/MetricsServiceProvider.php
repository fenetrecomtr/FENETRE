<?php

namespace App\Providers;

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\RenewalMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SecurityMetrics;
use App\Contracts\Dashboard\ServiceMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use Illuminate\Support\ServiceProvider;

/**
 * Kontrol Paneli ölçüm sözleşmelerini uygulamalarına bağlar.
 *
 * Kural: her `App\Contracts\Dashboard\XMetrics` sözleşmesi `App\Support\Dashboard\Sources\EloquentXMetrics`
 * sınıfına bağlanır; yeni bir ölçüm alanı eklenirken sözleşme `CONTRACTS` listesine yazılır ve kaynağı bu adla oluşturulur.
 */
class MetricsServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    private const CONTRACTS = [
        CustomerMetrics::class,
        LicenseMetrics::class,
        RevenueMetrics::class,
        RenewalMetrics::class,
        SupportMetrics::class,
        MonitoringMetrics::class,
        ModuleRequestMetrics::class,
        SecurityMetrics::class,
        ServiceMetrics::class,
    ];

    public function register(): void
    {
        foreach (self::CONTRACTS as $contract) {
            $this->app->bind($contract, 'App\\Support\\Dashboard\\Sources\\Eloquent'.class_basename($contract));
        }
    }
}
