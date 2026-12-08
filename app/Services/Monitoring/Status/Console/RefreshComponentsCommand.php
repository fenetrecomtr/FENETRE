<?php

namespace App\Services\Monitoring\Status\Console;

use App\Models\Monitoring\ComponentDaily;
use App\Services\Monitoring\Status\ComponentEvaluator;
use App\Services\Monitoring\Status\DefaultComponents;
use App\Settings\MonitoringSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * `monitoring:status-refresh` (dakikada bir): durum sayfası bileşenlerinin iç denetimlerini çalıştırır, günlük
 * sayaçları artırır ve günde bir kez saklama süresini aşan sayaçları siler. Hiç bileşen yoksa varsayılanları ekler.
 */
class RefreshComponentsCommand extends Command
{
    protected $signature = 'monitoring:status-refresh';

    protected $description = 'Durum sayfası bileşenlerini değerlendirir ve günlük çalışma süresi sayaçlarını günceller';

    public function handle(DefaultComponents $defaults, ComponentEvaluator $evaluator, MonitoringSettings $settings): int
    {
        $defaults->ensure();
        $changed = $evaluator->evaluateAll();

        $this->pruneOnce($settings->daily_retention_days);
        $this->info(__('monitoring_status.console.refreshed', ['changed' => $changed]));

        return self::SUCCESS;
    }

    /** Eski günlük sayaçları günde en çok bir kez siler. */
    private function pruneOnce(int $retentionDays): void
    {
        if (! Cache::add('monitoring:status:pruned:'.now()->toDateString(), true, now()->addDay())) {
            return;
        }

        ComponentDaily::query()->where('day', '<', now()->subDays($retentionDays)->toDateString())->delete();
    }
}
