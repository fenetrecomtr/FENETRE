<?php

namespace App\Console\Commands\Monitoring;

use App\Services\Monitoring\Passive\ActivationReconciler;
use Illuminate\Console\Command;

/** `monitoring:reconcile` (5 dakikada bir): kaçan pasif sinyalleri lisans bağlarının son görülme zamanından telafi eder. */
class Reconcile extends Command
{
    protected $signature = 'monitoring:reconcile';

    protected $description = 'İzleyicileri lisans bağlarının son görülme zamanıyla uzlaştırır';

    public function handle(ActivationReconciler $reconciler): int
    {
        $this->info(trans_choice('monitoring_engine.reconcile.done', $reconciler->reconcile()));

        return self::SUCCESS;
    }
}
