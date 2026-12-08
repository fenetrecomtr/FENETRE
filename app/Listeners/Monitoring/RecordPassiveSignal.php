<?php

namespace App\Listeners\Monitoring;

use App\Events\Monitoring\InstallationSeen;
use App\Services\Monitoring\Passive\PassiveSignalRecorder;
use Throwable;

/**
 * ERP kurulumundan gelen çağrıyı pasif sağlık sinyaline çevirir. İzleme hatası lisans yanıtını asla bozmamalı:
 * hata raporlanır, istisna dışarı sızmaz.
 */
class RecordPassiveSignal
{
    public function __construct(private readonly PassiveSignalRecorder $recorder) {}

    public function handle(InstallationSeen $event): void
    {
        try {
            $this->recorder->record($event->installation, $event->endpoint, $event->clientVersion, $event->at);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
