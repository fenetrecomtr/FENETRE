<?php

namespace App\Listeners\Monitoring;

use App\Events\Monitoring\MonitorStateChanged;
use App\Services\Monitoring\Engine\MonitoringNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Görünen durum değişimini yönetici bildirimine çevirir; `monitoring-notify` kuyruğunda çalışır. */
class NotifyOnStateChange implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly MonitoringNotifier $notifier) {}

    /** Bildirimler, denetim işlerini geciktirmemesi için ayrı kuyruğa yazılır. */
    public function viaQueue(): string
    {
        return (string) config('monitoring.queues.notify');
    }

    public function handle(MonitorStateChanged $event): void
    {
        $this->notifier->stateChanged($event);
    }
}
