<?php

namespace App\Services\Dashboard\Console;

use App\Services\Dashboard\DailySnapshotCapturer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Günlük ölçüm tarihçesini BUGÜN için yazar (idempotent; aynı gün tekrar çalıştırmak satır eklemez). Ölçümler şimdiki
 * durumdan okunduğundan geçmiş ya da gelecek güne yazma seçeneği yoktur.
 */
#[Signature('dashboard:snapshot')]
#[Description('Kontrol Paneli günlük ölçüm tarihçesini (MRR, etkin lisans, müşteri, açık bilet) yazar')]
class DashboardSnapshotCommand extends Command
{
    public function handle(DailySnapshotCapturer $capturer): int
    {
        $this->components->info(trans_choice('dashboard_data.commands.snapshot_done', $capturer->capture()));

        return self::SUCCESS;
    }
}
