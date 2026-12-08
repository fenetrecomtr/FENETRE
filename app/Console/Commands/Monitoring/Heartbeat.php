<?php

namespace App\Console\Commands\Monitoring;

use App\Services\Monitoring\Engine\EngineHealth;
use Illuminate\Console\Command;

/** `monitoring:heartbeat` (dakikada bir): zamanlayıcının yaşadığını gösteren motor nabzını yazar. */
class Heartbeat extends Command
{
    protected $signature = 'monitoring:heartbeat';

    protected $description = 'İzleme motoru nabzını yazar (bayatlık hesabının güvencesi)';

    public function handle(EngineHealth $engine): int
    {
        $engine->beat();

        $this->info(__('monitoring_engine.heartbeat.done'));

        return self::SUCCESS;
    }
}
