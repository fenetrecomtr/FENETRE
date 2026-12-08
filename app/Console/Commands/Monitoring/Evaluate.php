<?php

namespace App\Console\Commands\Monitoring;

use App\Services\Monitoring\Engine\EngineWatchdog;
use App\Services\Monitoring\Engine\IncidentReminders;
use App\Services\Monitoring\Engine\StaleDetector;
use Illuminate\Console\Command;

/**
 * `monitoring:evaluate` (dakikada bir): zaman geçişlerini (bayatlama, bakım giriş/çıkış) uygular ve açık
 * olaylar için hatırlatma gönderir. Motor nabzı kesikse bayatlık hesaplanmaz; durma bir kez duyurulur.
 */
class Evaluate extends Command
{
    protected $signature = 'monitoring:evaluate';

    protected $description = 'Zaman geçişlerini (bayatlama, bakım) uygular ve olay hatırlatmalarını gönderir';

    public function handle(StaleDetector $detector, IncidentReminders $reminders, EngineWatchdog $watchdog): int
    {
        $watchdog->check(force: true);

        $changed = $detector->sweep();
        $sent = $reminders->sweep();

        $this->info(__('monitoring_engine.evaluate.done', ['changed' => $changed, 'reminders' => $sent]));

        return self::SUCCESS;
    }
}
