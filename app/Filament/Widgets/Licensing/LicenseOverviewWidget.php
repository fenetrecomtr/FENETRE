<?php

namespace App\Filament\Widgets\Licensing;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ActivationSummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Kurulum izleme özeti: etkin lisans, süresi yaklaşan lisans ve alan adı bağları. Veri `LicenseMetrics`
 * sözleşmesinden gelir; kaynak yoksa "—" gösterilir (0 ile karışmaz). Kontrol paneline kaydı kontrol paneli
 * görevi yapar; bu yüzden otomatik keşif kapalıdır.
 */
class LicenseOverviewWidget extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;

    /** "Süresi yaklaşan" sayılan gün sayısı. */
    private const EXPIRING_DAYS = 30;

    /** Süresi yaklaşan lisans sayımı için okunan en çok satır; ulaşılırsa sayı "N+" gösterilir. */
    private const EXPIRING_CAP = 100;

    protected static bool $isDiscovered = false;

    protected static function requiredPermission(): Permission
    {
        return Permission::LicensesView;
    }

    /** @return array<int, Stat> */
    protected function getStats(): array
    {
        $metrics = app(LicenseMetrics::class);
        $activations = $metrics->activations();
        $summary = $activations->valueOr(null);

        return [
            Stat::make(__('license_panel.widget.active'), $this->number($metrics->activeCount())),
            Stat::make(__('license_panel.widget.expiring', ['days' => self::EXPIRING_DAYS]), $this->count($metrics->expiringWithin(self::EXPIRING_DAYS, self::EXPIRING_CAP)))
                ->color('warning'),
            Stat::make(__('license_panel.widget.bindings'), $summary instanceof ActivationSummary ? (string) $summary->active : '—')
                ->description($summary instanceof ActivationSummary ? __('license_panel.widget.released', ['count' => $summary->released]) : null),
        ];
    }

    /** @param  MetricResult<int>  $result */
    private function number(MetricResult $result): string
    {
        return $result->isUnavailable() ? '—' : (string) $result->valueOr(0);
    }

    /** @param  MetricResult<list<mixed>>  $result */
    private function count(MetricResult $result): string
    {
        if ($result->isUnavailable()) {
            return '—';
        }

        $count = count((array) $result->valueOr([]));

        return $count >= self::EXPIRING_CAP ? self::EXPIRING_CAP.'+' : (string) $count;
    }
}
