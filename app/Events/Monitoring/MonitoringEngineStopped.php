<?php

namespace App\Events\Monitoring;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;

/** İzleme motoru durdu (zamanlayıcı nabzı kesildi ya da kuyruk işçisi işleri almıyor); bu süre boyunca bayatlık hesaplanmaz. */
final class MonitoringEngineStopped
{
    use Dispatchable;

    /** @param  string  $cause  `scheduler` ya da `worker` */
    public function __construct(public readonly ?CarbonImmutable $lastBeatAt, public readonly string $cause = 'scheduler') {}
}
