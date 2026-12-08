<?php

namespace App\Services\Dashboard\Console;

use App\Services\Dashboard\DashboardMaintenance;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Süresi dolan uyarı erteleme kayıtlarını ve eski "son kayıt" satırlarını siler. */
#[Signature('dashboard:prune')]
#[Description('Kontrol Paneli ve arama yardımcı tablolarında saklama süresi dolan satırları siler')]
class DashboardPruneCommand extends Command
{
    public function handle(DashboardMaintenance $maintenance): int
    {
        $deleted = $maintenance->prune();

        $this->components->info(__('dashboard_data.commands.prune_done', ['dismissals' => $deleted['dismissals'], 'recent' => $deleted['recent_items']]));

        return self::SUCCESS;
    }
}
