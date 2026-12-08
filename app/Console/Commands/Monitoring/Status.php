<?php

namespace App\Console\Commands\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\InstallationMonitor;
use Illuminate\Console\Command;

/** `monitoring:status`: durum şeridinin komut satırı özeti (durum başına izleyici sayısı). */
class Status extends Command
{
    protected $signature = 'monitoring:status';

    protected $description = 'Durum başına izleyici sayısını gösterir';

    public function handle(): int
    {
        $counts = InstallationMonitor::query()->selectRaw('state, COUNT(*) as total')->groupBy('state')->pluck('total', 'state');

        $this->table(
            [__('monitoring_engine.status.state'), __('monitoring_engine.status.count')],
            collect(HealthState::cases())->map(fn (HealthState $state): array => [$state->getLabel(), (int) ($counts[$state->value] ?? 0)])->all(),
        );

        return self::SUCCESS;
    }
}
