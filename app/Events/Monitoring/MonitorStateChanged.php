<?php

namespace App\Events\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Bir izleyicinin GÖRÜNEN durumu değişti (ya da bayat izleyicide neden `lost_contact`'e yükseldi).
 * Değişimi kaydeden işlem tamamlandıktan sonra fırlatılır; bildirim ve canlı akış bunu dinler.
 */
final class MonitorStateChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly InstallationMonitor $monitor,
        public readonly ?HealthState $from,
        public readonly HealthState $to,
        public readonly StateReason $reason,
        public readonly ?MonitoringIncident $incident,
        public readonly CarbonImmutable $at,
    ) {}

    /** Durum aynı kaldı, yalnız bayatlık "iletişim kayıp" seviyesine yükseldi mi? */
    public function isLostContact(): bool
    {
        return $this->from === $this->to && $this->reason === StateReason::LostContact;
    }
}
