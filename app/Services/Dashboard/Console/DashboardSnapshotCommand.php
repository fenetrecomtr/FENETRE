<?php

namespace App\Services\Dashboard\Console;

use App\Services\Dashboard\DailySnapshotCapturer;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Günlük ölçüm tarihçesini yazar (idempotent; aynı gün tekrar çalıştırmak satır eklemez). */
#[Signature('dashboard:snapshot {--date= : Yazılacak gün (YYYY-AA-GG); varsayılan bugün}')]
#[Description('Kontrol Paneli günlük ölçüm tarihçesini (MRR, etkin lisans, müşteri, açık bilet) yazar')]
class DashboardSnapshotCommand extends Command
{
    public function handle(DailySnapshotCapturer $capturer): int
    {
        $date = $this->option('date') === null ? CarbonImmutable::now() : CarbonImmutable::parse((string) $this->option('date'));

        $this->components->info(__('dashboard_data.commands.snapshot_done', ['count' => $capturer->capture($date)]));

        return self::SUCCESS;
    }
}
